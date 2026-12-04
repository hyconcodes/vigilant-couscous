@props(['data'])

@php($url = \App\Support\Assets\AssetUrl::url($data['path'] ?? null))

@if ($url)
    <figure>
        <img
            src="{{ $url }}"
            alt="{{ $data['alt'] ?? '' }}"
            loading="lazy"
            decoding="async"
            class="h-auto w-full rounded-control"
        >

        @if (! empty($data['caption']))
            <figcaption class="mt-2 text-sm text-muted">{{ $data['caption'] }}</figcaption>
        @endif
    </figure>
@else
    <div class="rounded-control bg-chip px-4 py-3 text-sm text-muted">
        {{ $data['alt'] ?? 'Image unavailable' }}
    </div>
@endif
