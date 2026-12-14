@props(['tone' => 'info'])

@php
    $classes = match ($tone) {
        'success' => 'bg-success-soft text-success-ink',
        'warning' => 'bg-amber-soft text-amber-ink',
        'danger' => 'bg-danger-soft text-danger-ink',
        default => 'bg-chip text-fg-soft',
    };

    $role = in_array($tone, ['warning', 'danger'], true) ? 'alert' : 'status';
@endphp

<div {{ $attributes->class(['flex items-start gap-2.5 rounded-control px-4 py-3 text-sm font-medium', $classes]) }} role="{{ $role }}">
    <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        @switch($tone)
            @case('success')
                <path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                @break
            @case('warning')
                <path d="M12 3 2.5 20h19z" stroke-linejoin="round" />
                <path d="M12 9v4M12 16.5v.5" stroke-linecap="round" />
                @break
            @case('danger')
                <path d="M12 8v5M12 16.5v.5" stroke-linecap="round" />
                <circle cx="12" cy="12" r="9" />
                @break
            @default
                <circle cx="12" cy="12" r="9" />
                <path d="M12 11v5M12 7.5v.5" stroke-linecap="round" />
        @endswitch
    </svg>
    <span>{{ $slot }}</span>
</div>
