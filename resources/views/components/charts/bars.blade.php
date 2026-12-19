@props([
    'data' => [],
    'label' => '',
    'unit' => '',
    'height' => 140,
])

@php
    $rows = collect($data)
        ->map(fn (array $row): array => [
            'label' => (string) ($row['label'] ?? ''),
            'value' => (float) ($row['value'] ?? 0),
        ])
        ->values();

    $peak = max(1, (float) $rows->max('value'));
    $total = (float) $rows->sum('value');
@endphp

<figure {{ $attributes->class(['w-full']) }}>
    <figcaption class="flex flex-wrap items-baseline justify-between gap-2">
        <span class="text-xs font-semibold uppercase tracking-wide text-subtle">{{ $label }}</span>
        <span class="text-sm font-semibold tabular-nums">{{ number_format($total).$unit }}</span>
    </figcaption>

    @if ($rows->isEmpty())
        <div class="mt-2 grid place-items-center rounded-control border border-line bg-canvas text-xs text-muted" style="height: {{ $height }}px">
            No data yet
        </div>
    @else
        <div class="mt-2 flex items-end gap-2 rounded-control border border-line bg-canvas p-3" style="height: {{ $height }}px">
            @foreach ($rows as $row)
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1" wire:key="bar-{{ $loop->index }}">
                    <span class="text-[11px] font-semibold tabular-nums text-muted">{{ number_format($row['value']) }}</span>
                    <div class="w-full rounded-t-[4px] bg-brand-600" style="height: {{ max(2, round(($row['value'] / $peak) * 100)) }}%"></div>
                </div>
            @endforeach
        </div>

        <div class="mt-1.5 flex gap-2">
            @foreach ($rows as $row)
                <span class="min-w-0 flex-1 truncate text-center text-[11px] text-muted" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
            @endforeach
        </div>
    @endif
</figure>
