<?php

use Livewire\Component;

new class extends Component
{
    //
};
?>

<div class="space-y-6">
    <div class="space-y-3">
        <h1 class="text-3xl font-semibold tracking-tight">About</h1>
        <p class="max-w-2xl text-gray-600">
            This page was reached through Livewire's <code class="rounded bg-gray-100 px-1.5 py-0.5 text-sm">wire:navigate</code>
            SPA navigation, so only the page content was swapped in.
        </p>
    </div>

    <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-medium text-gray-900 underline">
        <span aria-hidden="true">&larr;</span>
        Back to Home
    </a>
</div>
