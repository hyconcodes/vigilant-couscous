<?php

use App\Support\Notifications\NotificationPreferences;
use Livewire\Component;

new class extends Component
{
    /** @var array<string, bool> */
    public array $preferences = [];

    public function mount(): void
    {
        $this->preferences = NotificationPreferences::for(auth()->user());
    }

    public function save(): void
    {
        NotificationPreferences::save(auth()->user(), $this->preferences);
        $this->preferences = NotificationPreferences::for(auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Notification preferences saved.');
    }
};
?>

<section
    class="card p-5 md:p-6"
    data-push-settings
    data-public-key="{{ config('webpush.vapid.public_key') }}"
    data-subscribe-url="{{ route('push.subscribe') }}"
    data-unsubscribe-url="{{ route('push.unsubscribe') }}"
>
    <h2 class="text-lg font-bold">Notifications</h2>
    <p class="mt-1 text-sm text-muted">
        Get a small push when someone replies, answers your question, follows you, or your content sells.
        We only ask your browser after you tap Enable.
    </p>

    <div class="mt-4 rounded-control border border-line bg-canvas p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-semibold">Push notifications</p>
                <p data-push-status class="mt-1 text-sm text-muted" role="status">Checking this browser…</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-ui.button type="button" data-push-enable class="w-auto">Enable notifications</x-ui.button>
                <x-ui.button type="button" data-push-disable variant="secondary" class="hidden w-auto">Turn off</x-ui.button>
            </div>
        </div>
        <p class="mt-3 text-xs text-muted">
            On iPhone, push only works after adding Praxmind to your Home Screen. Tap Share, then “Add to Home Screen”, then enable notifications here.
        </p>
    </div>

    <div data-install-prompt class="mt-3 hidden rounded-control border border-line bg-canvas p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-semibold">Install Praxmind</p>
                <p class="mt-1 text-sm text-muted">Add the app to your device for a faster, full-screen experience.</p>
            </div>
            <button type="button" data-install-button class="btn btn-secondary w-auto">Install app</button>
        </div>
    </div>

    <form wire:submit="save" class="mt-5 space-y-3">
        <p class="text-sm font-medium text-fg">Tell me about</p>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach (NotificationPreferences::labels() as $key => $label)
                <label class="flex cursor-pointer items-center gap-2 rounded-control border border-line bg-canvas px-3 py-2 text-sm">
                    <input type="checkbox" wire:model="preferences.{{ $key }}" class="size-4 rounded border-edge text-brand-600 focus:ring-brand-600">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <x-ui.button type="submit" variant="secondary" wire:loading.attr="disabled" wire:target="save" class="w-auto">
            Save notification preferences
        </x-ui.button>
    </form>
</section>
