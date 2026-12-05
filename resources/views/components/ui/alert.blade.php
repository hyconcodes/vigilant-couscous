@props(['tone' => 'info'])

@php
    $classes = match ($tone) {
        'success' => 'bg-mint-soft text-mint-ink',
        'warning' => 'bg-amber-soft text-amber-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        default => 'bg-cyan-soft text-cyan-ink',
    };

    $role = in_array($tone, ['warning', 'danger'], true) ? 'alert' : 'status';
@endphp

<div {{ $attributes->class(['rounded-control px-4 py-3 text-sm font-medium', $classes]) }} role="{{ $role }}">
    {{ $slot }}
</div>
