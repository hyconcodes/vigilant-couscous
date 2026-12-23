<?php

use App\Actions\Auth\EmailOtpService;
use App\Actions\Auth\GenerateUsername;
use App\Actions\Auth\RegisterUser;
use App\Enums\OtpPurpose;
use App\Support\Http\RateLimit;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public int $step = 1;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $termsAccepted = false;

    /** @var array{length: bool, upper: bool, lower: bool, number: bool} */
    public array $passwordRuleState = [
        'length' => false,
        'upper' => false,
        'lower' => false,
        'number' => false,
    ];

    public ?bool $passwordMatch = null;

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate(['name' => ['required', 'string', 'max:100']]);

            $this->step = 2;
            $this->passwordRuleState = $this->passwordRules();

            return;
        }

        $this->register();
    }

    public function back(): void
    {
        $this->step = 1;
        $this->resetValidation();
    }

    public function updatedPassword(): void
    {
        $this->passwordRuleState = $this->passwordRules();

        if ($this->password_confirmation !== '') {
            $this->updatedPasswordConfirmation();
        }
    }

    public function updatedPasswordConfirmation(): void
    {
        $this->passwordMatch = $this->password !== ''
            && $this->password === $this->password_confirmation;
    }

    public function register(): void
    {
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
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'termsAccepted' => ['accepted'],
        ]);

        $validated['username'] = app(GenerateUsername::class)->handle($this->email);

        $user = app(RegisterUser::class)->handle($validated);

        app(EmailOtpService::class)->send($user, OtpPurpose::EmailVerification);

        session()->put('pending_verification_user_id', $user->id);

        $this->redirect(route('verification.notice'), navigate: true);
    }

    /**
     * @return array{length: bool, upper: bool, lower: bool, number: bool}
     */
    private function passwordRules(): array
    {
        return [
            'length' => mb_strlen($this->password) >= 8,
            'upper' => preg_match('/[A-Z]/', $this->password) === 1,
            'lower' => preg_match('/[a-z]/', $this->password) === 1,
            'number' => preg_match('/[0-9]/', $this->password) === 1,
        ];
    }
};
?>

<div>
@if ($step === 1)
    <div>
        <x-auth.steps :current="1" :total="3" label="Your name" />

        <div class="mt-6 space-y-2">
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Create your account</h1>
            <p class="text-muted">Start with your name, or sign up with Google.</p>
        </div>

        @error('google')
            <x-ui.alert tone="danger" class="mt-6">{{ $message }}</x-ui.alert>
        @enderror

        <div class="mt-8">
            <x-ui.google-button label="Sign up with Google" />
        </div>

        <div class="mt-6 flex items-center gap-3" aria-hidden="true">
            <span class="h-px flex-1 bg-line"></span>
            <span class="text-xs font-semibold uppercase tracking-wide text-subtle">or with email</span>
            <span class="h-px flex-1 bg-line"></span>
        </div>

        <form wire:submit="nextStep" class="mt-6 space-y-4">
            <x-ui.field
                name="name"
                label="Full name"
                wire:model="name"
                autocomplete="name"
                placeholder="e.g. John Adeleke"
                required
            />

            <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="nextStep">
                <span wire:loading.remove wire:target="nextStep">Continue</span>
                <span wire:loading wire:target="nextStep">Checking…</span>
            </x-ui.button>
        </form>
    </div>
@else
    <div>
        <x-auth.steps :current="2" :total="3" label="Your email and password" />

        <div class="mt-6 space-y-2">
            <button type="button" wire:click="back" class="text-sm font-medium text-brand-fg hover:underline">
                Back to your name
            </button>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Create your account</h1>
            <p class="text-muted">Use an email and a password you will remember.</p>
        </div>

        <form wire:submit="register" class="mt-8 space-y-4">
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
                wire:model.live.debounce.300ms="password"
                autocomplete="new-password"
                help="8+ characters, with an uppercase letter, a lowercase letter and a number."
                required
            />

            @if ($password !== '')
                @php($met = collect($passwordRuleState)->filter()->count())

                <div class="-mt-1 space-y-2" aria-live="polite">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-medium text-muted">{{ $met }} of 4 rules met</span>
                        @if ($met === 4)
                            <span class="font-medium text-success-ink">Ready</span>
                        @endif
                    </div>

                    <div class="h-1.5 overflow-hidden rounded-pill bg-chip" role="progressbar" aria-valuemin="0" aria-valuemax="4" aria-valuenow="{{ $met }}">
                        <span class="block h-full rounded-pill bg-success transition-[width] duration-300" style="width: {{ $met * 25 }}%"></span>
                    </div>

                    <ul class="grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
                        @foreach (['length' => '8+ characters', 'upper' => 'Uppercase letter', 'lower' => 'Lowercase letter', 'number' => 'Number'] as $rule => $label)
                            <li @class(['flex items-center gap-1.5', 'text-success-ink' => $passwordRuleState[$rule], 'text-danger-ink' => ! $passwordRuleState[$rule]])>
                                @if ($passwordRuleState[$rule])
                                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                @else
                                    <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" />
                                    </svg>
                                @endif
                                {{ $label }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-ui.field
                name="password_confirmation"
                label="Confirm password"
                type="password"
                wire:model.live.debounce.300ms="password_confirmation"
                autocomplete="new-password"
                required
            />

            @if ($password_confirmation !== '')
                <p @class(['-mt-1 flex items-center gap-1.5 text-xs font-medium', 'text-success-ink' => $passwordMatch, 'text-danger-ink' => ! $passwordMatch])>
                    @if ($passwordMatch)
                        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    @else
                        <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" />
                        </svg>
                    @endif
                    {{ $passwordMatch ? 'Passwords match.' : 'Passwords do not match.' }}
                </p>
            @endif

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
    </div>
@endif
</div>
