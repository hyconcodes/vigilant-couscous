<?php

use Illuminate\Support\Facades\Password;
use Livewire\Component;

new class extends Component
{
    public string $email = '';

    public function send(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = Password::sendResetLink(['email' => $this->email]);

        if ($status === Password::RESET_LINK_SENT || $status === Password::INVALID_USER || $status === Password::RESET_THROTTLED) {
            $this->dispatch('toast', type: 'success', message: 'If an account matches that email, we sent a reset link.');
            $this->reset('email');

            return;
        }

        $this->addError('email', __($status));
    }
};
?>

<div class="mx-auto flex max-w-md flex-col justify-center px-4 py-12 md:py-20">
    <div class="space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Reset your password</h1>
        <p class="text-muted">Enter your email and we will send you a reset link.</p>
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
            <span wire:loading.remove wire:target="send">Send reset link</span>
            <span wire:loading wire:target="send">Sending…</span>
        </x-ui.button>
    </form>

    <p class="mt-6 text-sm text-muted">
        <a href="{{ route('login') }}" wire:navigate class="font-medium text-brand-fg hover:underline">Back to log in</a>
    </p>
</div>
