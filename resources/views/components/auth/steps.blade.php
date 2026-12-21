@props(['current' => 1, 'total' => 3, 'label' => ''])

<div {{ $attributes }}>
    <p class="text-sm font-medium text-muted">
        Step {{ $current }} of {{ $total }}: {{ $label }}
    </p>

    <div class="mt-2 flex gap-1.5" aria-hidden="true">
        @for ($step = 1; $step <= $total; $step++)
            <span @class([
                'h-1 flex-1 rounded-pill',
                'bg-brand-600' => $step <= $current,
                'bg-chip' => $step > $current,
            ])></span>
        @endfor
    </div>
</div>
