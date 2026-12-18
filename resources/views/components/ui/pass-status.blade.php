@props(['pass' => null, 'showEmpty' => false, 'href' => null])

@php
    $href ??= route('account.billing');
    $isActive = $pass && $pass->ends_at && $pass->ends_at->isFuture();
    $remainingMinutes = $isActive ? now()->diffInMinutes($pass->ends_at, true) : 0;
    $endingSoon = $isActive && $remainingMinutes <= 180;
@endphp

@if ($isActive)
    <a href="{{ $href }}" wire:navigate {{ $attributes->class(['inline-flex items-center gap-2 rounded-pill border px-3 py-1.5 text-xs font-semibold tabular-nums', 'border-line bg-chip text-fg' => ! $endingSoon, 'border-amber-soft bg-amber-soft text-amber-ink' => $endingSoon]) }}>
        <span class="size-1.5 rounded-full {{ $endingSoon ? 'bg-amber-ink' : 'bg-success' }}" aria-hidden="true"></span>
        {{ $pass->plan?->name ?? 'Pass' }} · {{ $pass->ends_at->diffForHumans(null, true) }} left
        @if ($endingSoon)
            · Ending soon
        @endif
    </a>
@else
    <a href="{{ $href }}" wire:navigate {{ $attributes->class(['inline-flex items-center gap-2 rounded-pill border border-line bg-chip px-3 py-1.5 text-xs font-semibold text-muted']) }}>
        <span class="size-1.5 rounded-full bg-subtle" aria-hidden="true"></span>
        {{ $showEmpty ? 'No active pass' : 'Get a pass' }}
    </a>
@endif
