<?php

use App\Actions\Auth\EmailOtpService;
use App\Enums\OtpPurpose;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.Str::lower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::validate([
            'email' => Str::lower($this->email),
            'password' => $this->password,
            'banned_at' => null,
        ])) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower($this->email)])->firstOrFail();

        RateLimiter::clear($key);

        if (! $user->hasVerifiedEmail()) {
            try {
                app(EmailOtpService::class)->send($user, OtpPurpose::EmailVerification);
            } catch (ValidationException) {
                // A recent code is still active; go straight to the code screen.
            }

            session()->put('pending_verification_user_id', $user->id);

            $this->redirect(route('verification.notice'), navigate: true);

            return;
        }

        Auth::login($user, $this->remember);
        session()->regenerate();

        $this->redirectIntended(route('explore'), navigate: true);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Log in</h1>
        <p class="text-muted">Welcome back. Pick up where you left off.</p>
    </div>

    @error('google')
        <x-ui.alert tone="danger" class="mt-6">{{ $message }}</x-ui.alert>
    @enderror

    <div class="mt-8">
        <x-ui.google-button />

        <p class="mt-3 text-center text-xs leading-relaxed text-muted">
            By continuing you agree to the
            <a href="{{ route('terms') }}" class="font-medium text-brand-fg hover:underline">Terms</a>
            and
            <a href="{{ route('privacy') }}" class="font-medium text-brand-fg hover:underline">Privacy Policy</a>.
        </p>
    </div>

    <div class="mt-6 flex items-center gap-3" aria-hidden="true">
        <span class="h-px flex-1 bg-line"></span>
        <span class="text-xs font-semibold uppercase tracking-wide text-subtle">or</span>
        <span class="h-px flex-1 bg-line"></span>
    </div>

    <form wire:submit="login" class="mt-6 space-y-4">
        <x-ui.field
            name="email"
            label="Email"
            type="email"
            wire:model="email"
            autocomplete="email"
            required
        />

        <x-ui.field
            name="password"
            label="Password"
            type="password"
            wire:model="password"
            autocomplete="current-password"
            required
        />

        <div class="flex items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" wire:model="remember" class="size-4 rounded border-edge text-brand-fg focus:ring-brand-600">
                Remember me
            </label>

            <a href="{{ route('password.request') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                Forgot password?
            </a>
        </div>

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Log in</span>
            <span wire:loading wire:target="login">Logging in…</span>
        </x-ui.button>
    </form>

    <p class="mt-6 text-sm text-muted">
        New here?
        <a href="{{ route('register') }}" wire:navigate class="font-medium text-brand-fg hover:underline">Create an account</a>.
    </p>
</div>
