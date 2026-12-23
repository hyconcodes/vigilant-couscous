<?php

use App\Actions\Auth\EmailOtpService;
use App\Enums\OtpPurpose;
use App\Models\User;
use App\Support\Auth\LoginDestination;
use App\Support\Http\RateLimit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $step = 'choices';

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function showEmail(): void
    {
        $this->step = 'email';
        $this->resetValidation();
    }

    public function showChoices(): void
    {
        $this->step = 'choices';
        $this->resetValidation();
    }

    public function login(): void
    {
        $this->step = 'email';

        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower($this->email);
        $ip = (string) request()->ip();

        foreach ([
            ['login', $email.'|'.$ip],
            ['login_ip', $ip],
            ['login_email', $email],
        ] as [$bucket, $identity]) {
            if (($seconds = RateLimit::remaining($bucket, $identity)) !== null) {
                throw ValidationException::withMessages([
                    'email' => 'Too many sign-in attempts. Try again in '.$seconds.' seconds.',
                ]);
            }
        }

        if (! Auth::validate([
            'email' => $email,
            'password' => $this->password,
            'banned_at' => null,
        ])) {
            RateLimit::hit('login', $email.'|'.$ip);
            RateLimit::hit('login_ip', $ip);
            RateLimit::hit('login_email', $email);

            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $user = User::query()->whereRaw('lower(email) = ?', [$email])->firstOrFail();

        RateLimit::clear('login', $email.'|'.$ip);
        RateLimit::clear('login_email', $email);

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

        if ($user->hasEnabledTwoFactorAuthentication()) {
            session()->put('login.id', $user->id);
            session()->put('login.remember', $this->remember);

            $this->redirect(route('two-factor.login'), navigate: true);

            return;
        }

        Auth::login($user, $this->remember);
        session()->regenerate();

        if ($user->requiresSecondFactor() && ! $user->hasSecondFactor()) {
            $this->redirect(route('security.show'), navigate: true);

            return;
        }

        $this->redirectIntended(app(LoginDestination::class)->for($user), navigate: true);
    }
};
?>

<div>
@if ($step === 'choices')
    <div class="space-y-2">
        <span class="chip">Welcome back</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Log in</h1>
        <p class="text-muted">Pick up where you left off.</p>
    </div>

    @error('google')
        <x-ui.alert tone="danger" class="mt-6">{{ $message }}</x-ui.alert>
    @enderror

    <div class="mt-8 space-y-3">
        <x-ui.google-button />

        <div data-passkey-login-wrap hidden>
            <x-ui.button type="button" variant="secondary" class="w-full" data-passkey-login>
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-600 text-white shadow-soft">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 9.25a3.25 3.25 0 0 1 3.25 3.25v2.75c0 1.2.16 2.37.47 3.5" />
                        <path d="M9 12.5a3 3 0 0 1 6 0v2.75c0 1.5.22 2.94.65 4.25" />
                        <path d="M6 12.5a6 6 0 0 1 12 0v2.75c0 1.8.24 3.52.7 5" />
                        <path d="M3.25 12.5a8.75 8.75 0 0 1 17.5 0v2.75c0 1.55.18 3.05.52 4.5" />
                        <path d="M9.25 20.75A15 15 0 0 1 8.8 17v-4.5" />
                        <path d="M12 16.75v1.5" />
                    </svg>
                </span>
                <span data-passkey-label>Passkey</span>
            </x-ui.button>
        </div>

        <p class="text-center text-xs leading-relaxed text-muted">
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

    <x-ui.button type="button" wire:click="showEmail" variant="secondary" class="mt-6 w-full">
        Log in with email or password
    </x-ui.button>
@else
    <div class="space-y-2">
        <button type="button" wire:click="showChoices" class="text-sm font-medium text-brand-fg hover:underline">
            All sign-in options
        </button>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Log in with email</h1>
        <p class="text-muted">Use the email and password on your account.</p>
    </div>

    <form wire:submit="login" class="mt-8 space-y-4">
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
                <input type="checkbox" id="remember" wire:model="remember" class="size-4 rounded border-edge text-brand-fg focus:ring-brand-600">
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
@endif
</div>
