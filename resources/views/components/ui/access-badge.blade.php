@props(['item', 'user' => null])

@php
    $viewer = $user ?? auth()->user();
    $isFree = ($item->access ?? null) === \App\Enums\AccessType::Free;
    $canOpen = $viewer ? $viewer->canAccessContent($item) : $isFree;
@endphp

@if ($isFree)
    <x-ui.badge tone="free">Free</x-ui.badge>
@elseif (! $canOpen)
    <x-ui.badge tone="locked">
        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <rect x="4" y="10" width="16" height="10" rx="2"/>
            <path d="M8 10V7a4 4 0 0 1 8 0v3" stroke-linecap="round"/>
        </svg>
        Pass
    </x-ui.badge>
@endif
