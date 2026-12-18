<?php

use App\Actions\Auth\EmailOtpService;
use App\Actions\Auth\SendPasswordSetupCode;
use App\Enums\OtpPurpose;
use App\Notifications\PasswordWasSetNotification;
use Illuminate\Auth\Events\PasswordReset;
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
        $user = auth()->user();

        if (! $user) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $this->email = $user->email;
    }

    public function save(): void
    {
        $this->validate([
            'code' => ['required', 'string', 'size:6', 'regex:/^\d{6}$/'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $user = auth()->user();

        try {
            app(EmailOtpService::class)->verify($user, OtpPurpose::PasswordSetup, $this->code);
        } catch (ValidationException $exception) {
            $this->addError('code', collect($exception->errors())->flatten()->first() ?? 'That code is not valid.');

            return;
        }

        $user->forceFill([
            'password' => $this->password,
            'password_set_at' => now(),
        ])->setRememberToken(Str::random(60));
        $user->save();

        event(new PasswordReset($user));
        $user->notify(new PasswordWasSetNotification);

        session()->flash('status', 'Password created. You can now sign in with your email too.');

        $this->redirect(route('settings'), navigate: true);
    }

    public function resend(SendPasswordSetupCode $sendCode): void
    {
        try {
            $sendCode->handle(auth()->user());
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
        <span class="chip">Optional</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Create your password</h1>
        <p class="text-muted">We sent a 6-digit code to <span class="font-medium text-fg">{{ $email }}</span>. You can keep using Google too.</p>
    </div>

    <form wire:submit="save" class="mt-8 space-y-4">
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

        <x-ui.field name="password" label="New password" type="password" wire:model="password" autocomplete="new-password" help="Use at least 8 characters." required />
        <x-ui.field name="password_confirmation" label="Confirm new password" type="password" wire:model="password_confirmation" autocomplete="new-password" required />

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Create password</span>
            <span wire:loading wire:target="save">Saving…</span>
        </x-ui.button>
    </form>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <button type="button" wire:click="resend" wire:loading.attr="disabled" wire:target="resend" class="text-sm font-medium text-brand-fg hover:underline">
            Send a new code
        </button>
        <a href="{{ route('settings') }}" wire:navigate class="text-sm font-medium text-muted hover:text-fg">Back to settings</a>
    </div>
</div>
