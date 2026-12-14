@props(['tone' => 'doc'])

@php
    $classes = match ($tone) {
        'free' => 'badge badge-free',
        'paid' => 'badge badge-paid',
        'ai' => 'badge badge-ai',
        'locked' => 'badge badge-locked',
        'error' => 'badge badge-error',
        default => 'badge badge-doc',
    };
@endphp

<span {{ $attributes->class($classes) }}>
    @if ($tone === 'error')
        <svg class="size-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v5M12 16.5v.5" stroke-linecap="round" />
        </svg>
    @endif
    {{ $slot }}
</span>
