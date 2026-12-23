<?php

namespace App\Http\Controllers;

use App\Actions\Auth\LinkSocialAccount;
use App\Actions\Auth\ResolveGoogleUser;
use App\Actions\Auth\SendWelcomeEmail;
use App\Support\Auth\LoginDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

final class GoogleAuthController extends Controller
{
    private const SCOPES = ['openid', 'email', 'profile'];

    public function redirect(Request $request): RedirectResponse
    {
        if (! filled(config('services.google.client_id')) || ! filled(config('services.google.client_secret'))) {
            return $this->backToLogin('Google sign-in is not configured yet. Use your email or contact support.');
        }

        $intent = $request->user() ? $request->query('intent') : null;

        if (in_array($intent, ['link', 'reauth'], true)) {
            $request->session()->put('google.intent', $intent);
        } else {
            $intent = null;
            $request->session()->forget('google.intent');
        }

        $driver = Socialite::driver('google')->setScopes(self::SCOPES);

        if ($intent === 'reauth') {
            // Force Google to ask again instead of silently reusing its session.
            $driver->with(['prompt' => 'login']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $intent = $request->session()->pull('google.intent');

        if ($request->query('error')) {
            return $this->back($intent, 'Google sign-in was cancelled. You can try again or use your email.');
        }

        try {
            $google = Socialite::driver('google')->setScopes(self::SCOPES)->user();
        } catch (InvalidStateException) {
            return $this->back($intent, 'That Google sign-in link expired. Please try again.');
        } catch (\Throwable $exception) {
            logger()->warning('Google sign-in failed.', ['exception' => $exception::class]);

            return $this->back($intent, 'Google sign-in could not finish. Please try again.');
        }

        $email = trim((string) $google->getEmail());
        $providerUserId = trim((string) $google->getId());

        if ($email === '' || $providerUserId === '') {
            return $this->back($intent, 'Google did not send the details we need. Please try another way.');
        }

        $account = [
            'provider' => 'google',
            'provider_user_id' => $providerUserId,
            'email' => mb_strtolower($email),
            'email_verified' => filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'name' => $google->getName(),
            'avatar_url' => $google->getAvatar(),
        ];

        if ($intent === 'link') {
            return $this->link($request, $account);
        }

        if ($intent === 'reauth') {
            return $this->reauth($request, $account);
        }

        try {
            $result = app(ResolveGoogleUser::class)->handle($account);
        } catch (ValidationException $exception) {
            return $this->backToLogin($exception->errors()['google'][0] ?? 'Google sign-in could not finish.');
        }

        Auth::login($result['user'], true);
        $request->session()->regenerate();
        $request->session()->put('auth.reauthenticated_at', time());

        $goal = $request->session()->get('pending_goal');

        app(SendWelcomeEmail::class)->handle(
            $result['user']->fresh(),
            is_string($goal) ? $goal : null,
        );

        if ($result['user']->requiresSecondFactor() && ! $result['user']->hasSecondFactor()) {
            return redirect()->route('security.show');
        }

        return redirect()->intended(app(LoginDestination::class)->for($result['user']));
    }

    /**
     * Confirm the signed-in person with Google before a sensitive change.
     *
     * @param  array<string, mixed>  $account
     */
    private function reauth(Request $request, array $account): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'google' => 'That confirmation window expired. Log in and try again.',
            ]);
        }

        if (! $account['email_verified']) {
            return redirect()->route('security.show')->withErrors([
                'google' => 'Google did not confirm this email address, so it cannot be used to confirm changes.',
            ]);
        }

        $linked = $user->socialAccounts()
            ->where('provider', 'google')
            ->where('provider_user_id', $account['provider_user_id'])
            ->exists();

        if (! $linked && mb_strtolower((string) $user->email) !== $account['email']) {
            return redirect()->route('security.show')->withErrors([
                'google' => 'Use the Google account that is connected to this Praxcamp account.',
            ]);
        }

        $request->session()->put('auth.reauthenticated_at', time());

        $minutes = max(1, (int) round((int) config('auth.password_timeout', 900) / 60));

        return redirect()->route('security.show')->with(
            'status',
            "Google confirmed. You can manage passkeys for the next {$minutes} minutes."
        );
    }

    /**
     * @param  array<string, mixed>  $account
     */
    private function link(Request $request, array $account): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return $this->backToLogin('Log in first, then connect Google from Settings.');
        }

        if (! $account['email_verified']) {
            return redirect()->route('settings')->withErrors([
                'google' => 'Google did not confirm this email address, so it cannot be connected.',
            ]);
        }

        try {
            app(LinkSocialAccount::class)->handle($user, $account, true);
        } catch (ValidationException $exception) {
            return redirect()->route('settings')->withErrors([
                'google' => $exception->errors()['google'][0] ?? 'Google could not be connected.',
            ]);
        }

        return redirect()->route('settings')->with('status', 'Google connected.');
    }

    private function back(?string $intent, string $message): RedirectResponse
    {
        $target = match (true) {
            $intent === 'reauth' => route('security.show'),
            $intent === 'link' => route('settings'),
            auth()->check() => route('settings'),
            default => route('login'),
        };

        return redirect()->to($target)->withErrors(['google' => $message]);
    }

    private function backToLogin(string $message): RedirectResponse
    {
        return $this->back(null, $message);
    }
}
