@props(['data'])

@php
    $url = (string) ($data['url'] ?? '');
    $embedUrl = \App\Support\Content\VideoEmbed::embedUrl($url);
    $provider = \App\Support\Content\VideoEmbed::label($url);
    $thumbnail = \App\Support\Content\VideoEmbed::thumbnailUrl($url);
    $title = $data['title'] ?? null;
@endphp

@if ($embedUrl)
    <details class="card overflow-hidden">
        <summary class="flex cursor-pointer list-none items-center gap-3 p-3">
            @if ($thumbnail)
                <img src="{{ $thumbnail }}" alt="" loading="lazy" class="h-16 w-28 rounded-control object-cover">
            @else
                <span class="grid h-16 w-28 place-items-center rounded-control bg-code text-code-fg" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                </span>
            @endif

            <span class="min-w-0">
                <span class="block text-sm font-semibold">{{ $title ?: 'Watch the video' }}</span>
                <span class="block text-xs text-muted">{{ $provider }} · open to load</span>
            </span>
        </summary>

        <div class="border-t border-line">
            <iframe
                src="{{ $embedUrl }}"
                title="{{ $title ?: 'Embedded video' }}"
                loading="lazy"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin"
                class="aspect-video w-full"
            ></iframe>
        </div>

        <div class="border-t border-line p-3">
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-brand-fg underline underline-offset-2">
                Open on {{ $provider }}
            </a>
        </div>
    </details>
@else
    <div class="rounded-control bg-danger-soft px-4 py-3 text-sm text-danger-ink">
        This video link is not from an allowed host.
    </div>
@endif
