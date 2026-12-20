@props(['topic' => null])

@php
    $slug = (string) ($topic?->slug ?? '');

    $icon = match (true) {
        str_contains($slug, 'ai') => 'bolt',
        str_contains($slug, 'web') => 'code',
        str_contains($slug, 'app') => 'device',
        str_contains($slug, 'data'), str_contains($slug, 'market') => 'chart',
        str_contains($slug, 'cyber') => 'shield',
        str_contains($slug, 'hard'), str_contains($slug, 'software') => 'chip',
        default => 'book',
    };
@endphp

<svg {{ $attributes->class('size-5') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
    @switch($icon)
        @case('bolt')
            <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" stroke-linecap="round" stroke-linejoin="round" />
            @break

        @case('code')
            <path d="m8 8-4 4 4 4M16 8l4 4-4 4M14 4l-4 16" stroke-linecap="round" stroke-linejoin="round" />
            @break

        @case('device')
            <rect x="7" y="2" width="10" height="20" rx="2" />
            <path d="M11 18h2" stroke-linecap="round" />
            @break

        @case('chart')
            <path d="M4 20V10M10 20V4M16 20v-7M22 20H2" stroke-linecap="round" stroke-linejoin="round" />
            @break

        @case('shield')
            <path d="M12 2 4 6v6c0 5 3.6 8.2 8 10 4.4-1.8 8-5 8-10V6l-8-4Z" stroke-linejoin="round" />
            <path d="m9 12 2 2 4-4" stroke-linecap="round" stroke-linejoin="round" />
            @break

        @case('chip')
            <rect x="6" y="6" width="12" height="12" rx="2" />
            <path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4" stroke-linecap="round" />
            @break

        @default
            <path d="M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4V4Z" stroke-linejoin="round" />
            <path d="M20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6V4Z" stroke-linejoin="round" />
    @endswitch
</svg>
