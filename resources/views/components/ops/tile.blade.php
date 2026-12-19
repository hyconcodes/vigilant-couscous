@props([
    'label' => '',
    'value' => null,
    'unit' => '',
    'sub' => null,
    'percent' => null,
    'tone' => 'brand',
])

@php
    $bar = match ($tone) {
        'success' => 'bg-success',
        'amber' => 'bg-amber-ink',
        'danger' => 'bg-danger-bright',
        default => 'bg-brand-600',
    };
@endphp

<div {{ $attributes->class(['card p-4']) }}>
    <p class="text-xs font-semibold uppercase tracking-wide text-subtle">{{ $label }}</p>

    <p class="mt-2 text-2xl font-bold tabular-nums">
        @if ($value === null)
            <span class="text-base font-medium text-muted">—</span>
        @else
            {{ $value }}<span class="text-sm font-semibold text-muted">{{ $unit }}</span>
        @endif
    </p>

    @if ($percent !== null)
        <div class="mt-3 h-1.5 w-full overflow-hidden rounded-pill bg-chip" role="presentation">
            <div class="{{ $bar }} h-full rounded-pill" style="width: {{ min(100, max(0, $percent)) }}%"></div>
        </div>
    @endif

    @if ($sub)
        <p class="mt-2 text-xs text-muted">{{ $sub }}</p>
    @endif
</div>
