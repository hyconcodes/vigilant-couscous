@props([
    'points' => [],
    'label' => '',
    'unit' => '',
    'max' => null,
    'height' => 120,
])

@php
    $values = array_values(array_map(fn ($value) => is_numeric($value) ? (float) $value : null, $points));
    $present = array_values(array_filter($values, fn ($value) => $value !== null));
    $peak = $present === [] ? 1 : max($present) * 1.15;
    $ceiling = max(($max ?? $peak) ?: 1, 0.0001);
    $count = max(count($values), 2);
    $slot = 100 / ($count - 1);

    $coords = [];
    foreach ($values as $index => $value) {
        if ($value === null) {
            continue;
        }

        $coords[] = [
            'x' => round($index * $slot, 3),
            'y' => round(100 - min(100, ($value / $ceiling) * 100), 3),
        ];
    }

    $line = '';
    foreach ($coords as $index => $coord) {
        $line .= ($index === 0 ? 'M' : 'L').$coord['x'].' '.$coord['y'].' ';
    }

    $area = $coords === [] ? '' : $line.'L'.end($coords)['x'].' 100 L'.$coords[0]['x'].' 100 Z';
    $latest = $present === [] ? null : end($present);
    $total = array_sum($present);
@endphp

<figure {{ $attributes->class(['w-full']) }}>
    <figcaption class="flex flex-wrap items-baseline justify-between gap-2">
        <span class="text-xs font-semibold uppercase tracking-wide text-subtle">{{ $label }}</span>
        <span class="text-sm font-semibold tabular-nums">
            {{ $latest === null ? 'No data' : number_format((float) $total).$unit }}
            <span class="text-xs font-medium text-muted">total</span>
        </span>
    </figcaption>

    <div class="mt-2 rounded-control border border-line bg-canvas p-2">
        @if ($coords === [])
            <div class="grid place-items-center text-xs text-muted" style="height: {{ $height }}px">No data yet</div>
        @else
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" role="img" aria-label="{{ $label }} over the last 30 days" class="w-full text-brand-fg" style="height: {{ $height }}px">
                @if ($area !== '')
                    <path d="{{ $area }}" fill="currentColor" fill-opacity="0.10" stroke="none"></path>
                @endif
                <path d="{{ $line }}" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"></path>
                @php($last = end($coords))
                <circle cx="{{ $last['x'] }}" cy="{{ $last['y'] }}" r="1.4" fill="currentColor" vector-effect="non-scaling-stroke"></circle>
            </svg>
        @endif
    </div>
</figure>
