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

<span {{ $attributes->class($classes) }}>{{ $slot }}</span>
