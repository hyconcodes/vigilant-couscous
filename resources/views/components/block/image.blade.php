@props(['data'])

@php($url = \App\Support\Assets\AssetUrl::url($data['path'] ?? null))
@php($alt = (string) ($data['alt'] ?? 'Lesson image'))

@if ($url)
    <figure x-data>
        <button
            type="button"
            class="group relative block w-full text-left"
            x-on:click="$refs.imageDialog.showModal()"
            aria-label="Open larger image: {{ $alt }}"
        >
            <img
                src="{{ $url }}"
                alt="{{ $alt }}"
                loading="lazy"
                decoding="async"
                @if (! empty($data['width'])) width="{{ (int) $data['width'] }}" @endif
                @if (! empty($data['height'])) height="{{ (int) $data['height'] }}" @endif
                class="h-auto w-full rounded-control border border-line object-contain"
            >
            <span class="pointer-events-none absolute right-3 top-3 rounded-pill bg-code/70 px-2.5 py-1 text-[11px] font-semibold text-code-fg opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                Tap to enlarge
            </span>
        </button>

        @if (! empty($data['caption']))
            <figcaption class="mt-2 text-sm text-muted">{{ $data['caption'] }}</figcaption>
        @endif

        <dialog
            x-ref="imageDialog"
            class="max-h-[92dvh] w-[min(1100px,94vw)] rounded-card border border-line bg-canvas p-0 text-fg shadow-lift backdrop:bg-scrim"
            x-on:click="$event.target === $el ? $el.close() : null"
            aria-label="Image preview"
        >
            <div class="flex max-h-[92dvh] flex-col">
                <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                    <p class="text-sm font-semibold">Image preview</p>
                    <form method="dialog">
                        <button type="submit" class="icon-btn" aria-label="Close image preview">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                <path d="M18 6 6 18M6 6l12 12" stroke-linecap="round" />
                            </svg>
                        </button>
                    </form>
                </div>
                <div class="overflow-auto p-4">
                    <img src="{{ $url }}" alt="{{ $alt }}" class="mx-auto h-auto max-w-full rounded-control">
                    @if (! empty($data['caption']))
                        <p class="mx-auto mt-3 max-w-[70ch] text-sm text-muted">{{ $data['caption'] }}</p>
                    @endif
                </div>
            </div>
        </dialog>
    </figure>
@else
    <div class="rounded-control bg-chip px-4 py-3 text-sm text-muted">
        {{ $data['alt'] ?? 'Image unavailable' }}
    </div>
@endif
