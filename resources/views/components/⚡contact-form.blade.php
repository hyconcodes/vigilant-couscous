<?php

use App\Mail\ContactMessage;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $message = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->sent = false;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $contactEmail = config('legal.contact_email') ?: app(PlatformSettings::class)->contactEmail();

        if (! $contactEmail) {
            $this->addError('message', 'Contact is not configured yet. Please try again later.');

            return;
        }

        $key = 'contact:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('message', 'Too many messages. Please try again in a few minutes.');

            return;
        }

        RateLimiter::hit($key, 600);

        Mail::to($contactEmail)->send(new ContactMessage(
            senderName: $validated['name'],
            senderEmail: $validated['email'],
            body: $validated['message'],
        ));

        $this->reset('name', 'email', 'message');
        $this->sent = true;
        $this->dispatch('toast', type: 'success', message: 'Message sent. We will reply to the email address you gave us.');
    }
};
?>

<div class="card p-5 md:p-6">
    @if ($sent)
        <x-ui.alert tone="success" class="mb-4">
            Message sent. We will reply to the email address you gave us.
        </x-ui.alert>
    @endif

    @if (! (config('legal.contact_email') ?: app(\App\Support\PlatformSettings::class)->contactEmail()))
        <x-ui.alert tone="warning" class="mb-4">
            Contact is not configured yet. A Superadmin can set the contact email in Admin → Settings.
        </x-ui.alert>
    @endif

    <form wire:submit="send" class="space-y-4">
        <x-ui.field
            name="name"
            label="Your name"
            wire:model="name"
            autocomplete="name"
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

        <x-ui.textarea
            name="message"
            label="Message"
            wire:model="message"
            rows="6"
            required
        />

        <x-ui.button type="submit" class="w-full md:w-auto" wire:loading.attr="disabled" wire:target="send">
            <span wire:loading.remove wire:target="send">Send message</span>
            <span wire:loading wire:target="send">Sending…</span>
        </x-ui.button>
    </form>
</div>
