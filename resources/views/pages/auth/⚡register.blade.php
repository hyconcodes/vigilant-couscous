<?php

use App\Actions\Auth\EmailOtpService;
use App\Actions\Auth\RegisterUser;
use App\Enums\OtpPurpose;
use App\Rules\NotReservedUsername;
use App\Support\Http\RateLimit;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $termsAccepted = false;

    public function register(): void
    {
        $this->username = Str::lower(trim($this->username));
        $this->email = Str::lower(trim($this->email));

        $ip = (string) request()->ip();

        if (($seconds = RateLimit::remaining('register', $ip)) !== null) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-up attempts. Try again in '.$seconds.' seconds.',
            ]);
        }

        RateLimit::hit('register', $ip);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'lowercase',
                'min:3',
                'max:20',
                'regex:/^[a-z0-9_]+$/',
                new NotReservedUsername,
                Rule::unique('users', 'username'),
            ],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'termsAccepted' => ['accepted'],
        ]);

        $user = app(RegisterUser::class)->handle($validated);

        app(EmailOtpService::class)->send($user, OtpPurpose::EmailVerification);

        session()->put('pending_verification_user_id', $user->id);

        $this->redirect(route('verification.notice'), navigate: true);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Create your account</h1>
        <p class="text-muted">Start with one Build. You can change your details later.</p>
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

    <form wire:submit="register" class="mt-6 space-y-4">
        <x-ui.field
            name="name"
            label="Name"
            wire:model="name"
            autocomplete="name"
            required
        />

        <x-ui.field
            name="username"
            label="Username"
            wire:model="username"
            autocomplete="username"
            help="3–20 characters: lowercase letters, numbers or underscores."
            required
        />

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
            autocomplete="new-password"
            help="Use at least 8 characters."
            required
        />

        <x-ui.field
            name="password_confirmation"
            label="Confirm password"
            type="password"
            wire:model="password_confirmation"
            autocomplete="new-password"
            required
        />

        <label class="flex items-start gap-2 text-sm text-muted">
            <input type="checkbox" wire:model="termsAccepted" class="mt-0.5 size-4 rounded border-edge text-brand-fg focus:ring-brand-600" required>
            <span>
                I agree to the
                <a href="{{ route('terms') }}" class="font-medium text-brand-fg hover:underline">Terms</a>
                and
                <a href="{{ route('privacy') }}" class="font-medium text-brand-fg hover:underline">Privacy Policy</a>.
            </span>
        </label>
        @error('termsAccepted')
            <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="register">
            <span wire:loading.remove wire:target="register">Create account</span>
            <span wire:loading wire:target="register">Creating account…</span>
        </x-ui.button>
    </form>

    <p class="mt-6 text-sm text-muted">
        Already have an account?
        <a href="{{ route('login') }}" wire:navigate class="font-medium text-brand-fg hover:underline">Log in</a>.
    </p>
</div>
