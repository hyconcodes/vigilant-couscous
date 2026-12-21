<?php

use App\Actions\Auth\EmailOtpService;
use App\Enums\OtpPurpose;
use App\Models\User;
use App\Support\Http\RateLimit;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.auth')] class extends Component
{
    public string $email = '';

    public function send(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = Str::lower(trim($this->email));
        $ip = (string) request()->ip();

        if (RateLimit::remaining('forgot_ip', $ip) !== null || RateLimit::remaining('forgot_email', $email) !== null) {
            $this->dispatch('toast', type: 'success', message: 'If an account matches that email, we sent a code.');

            return;
        }

        RateLimit::hit('forgot_ip', $ip);
        RateLimit::hit('forgot_email', $email);

        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if ($user) {
            try {
                app(EmailOtpService::class)->send($user, OtpPurpose::PasswordReset);
            } catch (ValidationException) {
                // A recent code is still active.
            }
        }

        session()->put('password_reset_email', $email);

        $this->dispatch('toast', type: 'success', message: 'If an account matches that email, we sent a 6-digit code.');

        $this->redirect(route('password.reset'), navigate: true);
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Reset your password</h1>
        <p class="text-muted">Enter your email and we will send you a 6-digit code.</p>
    </div>

    <form wire:submit="send" class="mt-8 space-y-4">
        <x-ui.field
            name="email"
            label="Email"
            type="email"
            wire:model="email"
            autocomplete="email"
            required
        />

        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="send">
            <span wire:loading.remove wire:target="send">Send code</span>
            <span wire:loading wire:target="send">Sending…</span>
        </x-ui.button>
    </form>

    <p class="mt-6 text-sm text-muted">
        <a href="{{ route('login') }}" wire:navigate class="font-medium text-brand-fg hover:underline">Back to log in</a>
    </p>
</div>
