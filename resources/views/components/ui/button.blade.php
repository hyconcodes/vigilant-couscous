@props(['variant' => 'primary', 'type' => 'button'])

@php
    $classes = [
        'btn' => $variant === 'primary',
        'btn btn-secondary' => $variant === 'secondary',
        'btn btn-commit' => $variant === 'commit',
        'btn btn-danger' => $variant === 'danger',
        'btn btn-ghost' => $variant === 'ghost',
    ];
@endphp

@if ($attributes->has('href'))
    <a {{ $attributes->class($classes) }} wire:loading.attr="disabled" wire:loading.class="opacity-60">
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }} wire:loading.attr="disabled" wire:loading.class="opacity-60">
        {{ $slot }}
    </button>
@endif
