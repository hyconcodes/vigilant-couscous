@props(['path' => false])

<svg {{ $attributes->class('size-5') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
    @if ($path)
        <circle cx="6" cy="19" r="2" />
        <circle cx="18" cy="5" r="2" />
        <path d="M8 19h5a5 5 0 0 0 5-5V7" stroke-linecap="round" />
    @else
        <rect x="3" y="4" width="18" height="16" rx="2" />
        <path d="M3 9h18M7 6.5h.01M10 6.5h.01" stroke-linecap="round" />
    @endif
</svg>
