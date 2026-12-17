@props(['variant' => 'xmas'])

@php($variant = match ($variant) {
    'lamp', 'bulb' => 'lamp',
    'celestial' => 'celestial',
    default => 'xmas',
})

@if ($variant === 'xmas')
    <button
        type="button"
        {{ $attributes->class('icon-btn relative overflow-visible') }}
        data-theme-toggle
        data-theme-variant="xmas"
        aria-label="Switch to dark theme"
        aria-pressed="false"
    >
        <svg class="size-6" viewBox="0 0 32 32" aria-hidden="true">
            <path d="M16 3 10 13h3l-5 8h4l-4 6h16l-4-6h4l-5-8h3z" class="fill-success" />
            <rect x="14" y="27" width="4" height="3" rx="1" class="fill-amber-ink" />
            <path d="m16 4 1 2-1 2-1-2z" class="fill-amber" />
            <circle cx="10" cy="15" r="1.5" class="xmas-light xmas-light--1 fill-amber" />
            <circle cx="22" cy="15" r="1.5" class="xmas-light xmas-light--2 fill-brand-fg" />
            <circle cx="8" cy="21" r="1.5" class="xmas-light xmas-light--3 fill-brand-fg" />
            <circle cx="24" cy="21" r="1.5" class="xmas-light xmas-light--4 fill-amber" />
            <circle cx="12" cy="19" r="1.4" class="xmas-light xmas-light--5 fill-amber" />
            <circle cx="20" cy="19" r="1.4" class="xmas-light xmas-light--2 fill-brand-fg" />
            <circle cx="16" cy="24" r="1.4" class="xmas-light xmas-light--1 fill-amber" />
        </svg>
    </button>
@else
    @if ($variant === 'lamp')
        <div
            {{ $attributes->class('icon-btn relative overflow-visible p-0') }}
            data-theme-lamp
            data-theme-variant="lamp"
            data-lamp-on="false"
            role="group"
            aria-label="Theme"
        >
            <svg class="pointer-events-none size-7" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">
                <path d="M16 1v5" class="stroke-edge" stroke-linecap="round" />
                <path d="M8 13h16l-3-7H11z" class="fill-fg stroke-fg" />
                <circle cx="16" cy="16" r="5" class="lamp-glow fill-amber" stroke="none" />
                <path d="M9 18 7 20M23 18l2 2M16 23v3" class="lamp-ray stroke-amber" stroke-linecap="round" />

                <g class="lamp-cord" data-lamp-cord="light">
                    <path d="M11 13v13" class="stroke-edge" stroke-linecap="round" />
                    <circle cx="11" cy="27" r="1.6" class="fill-amber" stroke="none" />
                </g>
                <g class="lamp-cord" data-lamp-cord="dark">
                    <path d="M21 13v13" class="stroke-edge" stroke-linecap="round" />
                    <circle cx="21" cy="27" r="1.6" class="fill-brand-fg" stroke="none" />
                </g>
            </svg>

            <button
                type="button"
                class="absolute inset-y-0 left-0 w-1/2 rounded-l-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg"
                data-theme-lamp-pull="light"
                aria-label="Pull the light cord"
                aria-pressed="false"
            ></button>
            <button
                type="button"
                class="absolute inset-y-0 right-0 w-1/2 rounded-r-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-fg"
                data-theme-lamp-pull="dark"
                aria-label="Pull the dark cord"
                aria-pressed="false"
            ></button>
        </div>
    @else
        <button
            type="button"
            {{ $attributes->class('icon-btn relative overflow-visible') }}
            data-theme-celestial
            data-theme-variant="celestial"
            data-theme="light"
            aria-label="Switch to moonlight"
            aria-pressed="false"
        >
            <svg class="size-6" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <g class="celestial-sun">
                    <circle cx="16" cy="16" r="6" class="fill-amber stroke-amber" />
                    <path d="M16 2v3M16 27v3M2 16h3M27 16h3M6 6l2 2M24 24l2 2M6 26l2-2M24 8l2-2" class="stroke-amber" stroke-linecap="round" />
                </g>
                <g class="celestial-moon">
                    <path d="M22 7c-5 1-8 5-8 9s3 8 8 9c-6 1-12-3-12-9s6-10 12-9Z" class="fill-amber stroke-amber" stroke-linejoin="round" />
                    <circle cx="24" cy="9" r="1" class="fill-amber" stroke="none" />
                    <circle cx="26" cy="14" r="0.8" class="fill-amber" stroke="none" />
                </g>
            </svg>
        </button>
    @endif
@endif
