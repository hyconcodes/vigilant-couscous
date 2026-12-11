@props(['endsAt'])

@php
    $iso = $endsAt instanceof \Carbon\CarbonInterface ? $endsAt->toIso8601String() : (string) $endsAt;
@endphp

<div
    {{ $attributes->class('inline-flex items-center gap-2 text-sm font-semibold tabular-nums') }}
    x-data="{
        endsAt: new Date(@js($iso)).getTime(),
        remaining: 0,
        announced: '',
        tick() {
            this.remaining = Math.max(0, this.endsAt - Date.now());
            const minutes = Math.floor(this.remaining / 60000);
            if (minutes <= 120 && this.announced === '' && minutes > 0) {
                this.announced = 'Your pass ends in 2 hours.';
            }
        },
        init() {
            this.tick();
            setInterval(() => this.tick(), 60000);
        },
        get label() {
            const minutes = Math.floor(this.remaining / 60000);
            if (minutes <= 0) return 'Ended';
            const hours = Math.floor(minutes / 60);
            const rest = minutes % 60;
            return hours > 0 ? hours + 'h ' + rest + 'm left' : rest + 'm left';
        },
    }"
    role="timer"
    aria-label="Time left on your pass"
>
    <svg class="size-4 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
        <circle cx="12" cy="12" r="9"/>
        <path d="M12 7v5l3 2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span x-text="label">{{ $endsAt instanceof \Carbon\CarbonInterface ? $endsAt->diffForHumans(null, true).' left' : '' }}</span>
    <span class="sr-only" aria-live="polite" x-text="announced"></span>
</div>
