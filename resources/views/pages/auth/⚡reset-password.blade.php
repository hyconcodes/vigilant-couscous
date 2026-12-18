<?php

use App\Actions\Auth\EmailOtpService;
use App\Actions\Auth\SendWelcomeEmail;
use App\Enums\OtpPurpose;
use App\Models\User;
use App\Notifications\PasswordWasSetNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $email = '';

    public string $code = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->email = (string) session('password_reset_email', request('email', ''));

        if ($this->email === '') {
            $this->redirect(route('password.request'), navigate: true);
        }
    }

    public function resetPassword(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'code' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower(trim($this->email))])->first();

        if (! $user) {
            $this->addError('code', 'That code is not valid.');

            return;
        }

        try {
            app(EmailOtpService::class)->verify($user, OtpPurpose::PasswordReset, $this->code);
        } catch (ValidationException $exception) {
            $this->addError('code', collect($exception->errors())->flatten()->first() ?? 'That code is not valid.');

            return;
        }

        $user->forceFill([
            'password' => $this->password,
            'password_set_at' => now(),
        ])->setRememberToken(Str::random(60));
        $user->save();

        if ($user->email_verified_at === null) {
            $user->markEmailAsVerified();
        }

        event(new PasswordReset($user));
        $user->notify(new PasswordWasSetNotification);

        app(SendWelcomeEmail::class)->handle($user->fresh());

        session()->forget('password_reset_email');

        Auth::login($user, true);
        session()->regenerate();

        session()->flash('status', 'Password reset. You are signed in.');

        $this->redirect(route('explore'), navigate: true);
    }

    public function resend(): void
    {
        $user = User::query()->whereRaw('lower(email) = ?', [Str::lower(trim($this->email))])->first();

        if (! $user) {
            $this->dispatch('toast', type: 'success', message: 'If an account matches that email, we sent a code.');

            return;
        }

        try {
            app(EmailOtpService::class)->send($user, OtpPurpose::PasswordReset);
        } catch (ValidationException $exception) {
            $this->addError('code', collect($exception->errors())->flatten()->first() ?? 'Wait before requesting another code.');

            return;
        }

        $this->dispatch('toast', type: 'success', message: 'A fresh 6-digit code is on its way.');
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Choose a new password</h1>
        <p class="text-muted">
            Enter the code we sent to <span class="font-medium text-fg">{{ $email }}</span>.
        </p>
    </div>

    <form wire:submit="resetPassword" class="mt-8 space-y-4">
        <x-ui.field
            name="email"
            label="Email"
            type="email"
            wire:model="email"
            autocomplete="email"
            readonly
        />

        <x-ui.field
            name="code"
            label="6-digit code"
            wire:model="code"
            inputmode="numeric"
            autocomplete="one-time-code"
            maxlength="6"
            placeholder="000000"
            help="The code expires in 10 minutes."
            required
        />

        <x-ui.field
            name="password"
            label="New password"
            type="password"
            wire:model="password"
            autocomplete="new-password"
            required
        />

        <x-ui.field
            name="password_confirmation"
            label="Confirm new password"
            type="password"
            wire:model="password_confirmation"
            autocomplete="new-password"
            required
        />

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="resetPassword">
            <span wire:loading.remove wire:target="resetPassword">Reset password</span>
            <span wire:loading wire:target="resetPassword">Resetting…</span>
        </x-ui.button>
    </form>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <button type="button" wire:click="resend" wire:loading.attr="disabled" wire:target="resend" class="text-sm font-medium text-brand-fg hover:underline">
            Send a new code
        </button>
        <a href="{{ route('login') }}" wire:navigate class="text-sm font-medium text-muted hover:text-fg">Back to log in</a>
    </div>
</div>
