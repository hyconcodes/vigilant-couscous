<?php

use App\Actions\Auth\RegisterUser;
use App\Enums\Currency;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $preferred_currency = 'NGN';

    public string $country = '';

    public function register(): void
    {
        $this->username = Str::lower(trim($this->username));
        $this->email = Str::lower(trim($this->email));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'lowercase',
                'min:3',
                'max:20',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('users', 'username'),
            ],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'preferred_currency' => ['required', Rule::in(Currency::values())],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
        ]);

        $validated['country'] = $validated['country'] !== '' ? Str::upper($validated['country']) : null;

        $user = app(RegisterUser::class)->handle($validated);

        Auth::login($user);
        session()->regenerate();

        $this->redirect(route('me'), navigate: true);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Create your account</h1>
        <p class="text-muted">Start with one Build. You can change your details later.</p>
    </div>

    <form wire:submit="register" class="mt-8 space-y-4">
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

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="preferred_currency" class="block text-sm font-medium text-fg">Preferred currency</label>
                <select
                    id="preferred_currency"
                    name="preferred_currency"
                    wire:model="preferred_currency"
                    class="field mt-1.5"
                >
                    @foreach (Currency::cases() as $currency)
                        <option value="{{ $currency->value }}">{{ $currency->value }} · {{ $currency->label() }}</option>
                    @endforeach
                </select>
                @error('preferred_currency')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </div>

            <x-ui.field
                name="country"
                label="Country"
                wire:model="country"
                autocomplete="country"
                help="Two-letter code, e.g. NG."
            />
        </div>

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
