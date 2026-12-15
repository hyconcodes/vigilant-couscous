<?php

namespace App\Http\Controllers;

use App\Actions\Auth\LinkSocialAccount;
use App\Actions\Auth\ResolveGoogleUser;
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

        if ($request->user() && $request->query('intent') === 'link') {
            $request->session()->put('google.intent', 'link');
        } else {
            $request->session()->forget('google.intent');
        }

        return Socialite::driver('google')
            ->setScopes(self::SCOPES)
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->query('error')) {
            $request->session()->forget('google.intent');

            return $this->backToLogin('Google sign-in was cancelled. You can try again or use your email.');
        }

        try {
            $google = Socialite::driver('google')->setScopes(self::SCOPES)->user();
        } catch (InvalidStateException) {
            $request->session()->forget('google.intent');

            return $this->backToLogin('That Google sign-in link expired. Please try again.');
        } catch (\Throwable $exception) {
            $request->session()->forget('google.intent');
            logger()->warning('Google sign-in failed.', ['exception' => $exception::class]);

            return $this->backToLogin('Google sign-in could not finish. Please try again.');
        }

        $email = trim((string) $google->getEmail());
        $providerUserId = trim((string) $google->getId());

        if ($email === '' || $providerUserId === '') {
            return $this->backToLogin('Google did not send the details we need. Please try another way.');
        }

        $account = [
            'provider' => 'google',
            'provider_user_id' => $providerUserId,
            'email' => mb_strtolower($email),
            'email_verified' => filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'name' => $google->getName(),
            'avatar_url' => $google->getAvatar(),
        ];

        $intent = $request->session()->pull('google.intent');

        if ($intent === 'link') {
            return $this->link($request, $account);
        }

        try {
            $result = app(ResolveGoogleUser::class)->handle($account);
        } catch (ValidationException $exception) {
            return $this->backToLogin($exception->errors()['google'][0] ?? 'Google sign-in could not finish.');
        }

        Auth::login($result['user'], true);
        $request->session()->regenerate();

        if ($result['created']) {
            $request->session()->put('auth.new_user', true);

            return redirect()->route('quiz.show');
        }

        if ($request->session()->has('pending_goal')) {
            return redirect()->route('quiz.show');
        }

        return redirect()->intended(route('me'));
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

    private function backToLogin(string $message): RedirectResponse
    {
        $target = auth()->check() ? route('settings') : route('login');

        return redirect()->to($target)->withErrors(['google' => $message]);
    }
}
