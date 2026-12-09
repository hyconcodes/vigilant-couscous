<?php

use App\Mail\ContactMessage;
use App\Support\PlatformSettings;
use App\Support\Seo\PageMeta;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $email = '';

    public string $message = '';

    public function mount(): void
    {
        PageMeta::share(
            'Contact: Praxcamp',
            'Contact the Praxcamp team for help with learning, publishing, payments or your account.',
        );
    }

    public function send(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $contactEmail = app(PlatformSettings::class)->contactEmail();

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
        $this->dispatch('toast', type: 'success', message: 'Message sent. We will reply to the email address you gave us.');
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="grid gap-8 lg:grid-cols-[1fr_1.1fr] lg:gap-12">
        <div class="max-w-xl space-y-4">
            <span class="chip">Contact</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">
                Tell us what you are trying to learn.
            </h1>
            <p class="text-base leading-relaxed text-muted">
                Questions about a Build, a payment, or becoming a Mentor? Send a message and we will get back to you.
            </p>

            @if (app(\App\Support\PlatformSettings::class)->contactEmail())
                <p class="text-sm text-muted">
                    Prefer email? Write to
                    <a href="mailto:{{ app(\App\Support\PlatformSettings::class)->contactEmail() }}" class="font-medium text-brand-fg underline underline-offset-2">
                        {{ app(\App\Support\PlatformSettings::class)->contactEmail() }}
                    </a>.
                </p>
            @endif
        </div>

        <div class="card p-5 md:p-6">
            @if (! app(\App\Support\PlatformSettings::class)->contactEmail())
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
    </div>
</div>
