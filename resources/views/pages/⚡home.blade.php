<?php

use Livewire\Component;

new class extends Component
{
    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }
};
?>

<div class="space-y-8">
    <div class="space-y-3">
        <h1 class="text-3xl font-semibold tracking-tight">Livewire is ready</h1>
        <p class="max-w-2xl text-gray-600">
            This page is a Livewire page component rendered inside the SPA layout.
            Navigate with the links above and the page updates without a full reload.
        </p>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <p class="text-sm font-medium text-gray-500">Interactive counter</p>
        <div class="mt-3 flex items-center gap-4">
            <span class="text-4xl font-semibold tabular-nums">{{ $count }}</span>
            <button
                type="button"
                wire:click="increment"
                class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-700"
            >
                Increment
            </button>
        </div>
    </div>

    <a href="{{ route('about') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-medium text-gray-900 underline">
        Continue to the About page
        <span aria-hidden="true">&rarr;</span>
    </a>
</div>
