@props(['path' => null, 'topic' => null, 'alt' => '', 'fill' => false, 'label' => true])

@php
    $url = \App\Support\Assets\AssetUrl::url($path);
    $slug = $topic?->slug ?? 'web-development';

    $gradient = match (true) {
        str_contains($slug, 'web') => 'cover-web',
        str_contains($slug, 'app') => 'cover-app',
        str_contains($slug, 'data') => 'cover-data',
        str_contains($slug, 'market') => 'cover-marketing',
        str_contains($slug, 'cyber') => 'cover-cyber',
        str_contains($slug, 'hard'), str_contains($slug, 'software') => 'cover-hardware',
        str_contains($slug, 'ai') => 'cover-ai',
        default => 'cover-web',
    };
@endphp

@if ($url)
    <img
        src="{{ $url }}"
        alt="{{ $alt }}"
        loading="lazy"
        decoding="async"
        {{ $attributes->class($fill ? 'absolute inset-0 h-full w-full object-cover' : 'aspect-video w-full rounded-card object-cover') }}
    >
@else
    <div {{ $attributes->class([$fill ? 'absolute inset-0 h-full w-full' : 'flex aspect-video w-full items-end overflow-hidden rounded-card p-4', $gradient]) }}>
        @if ($label)
            <span class="rounded-pill bg-code/35 px-3 py-1 text-xs font-semibold text-code-fg backdrop-blur">
                {{ $topic?->name ?? 'Praxcamp' }}
            </span>
        @endif
    </div>
@endif
