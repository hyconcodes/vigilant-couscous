@props(['title' => null, 'eyebrow' => null, 'inverted' => false])

<article @class([
    'rounded-card p-5 md:p-6',
    'bg-fg text-canvas' => $inverted,
    'bg-canvas shadow-soft' => ! $inverted,
])>
    @if ($eyebrow)
        <p @class(['text-xs font-bold uppercase tracking-wide', 'text-canvas/70' => $inverted, 'text-subtle' => ! $inverted])>
            {{ $eyebrow }}
        </p>
    @endif

    @if ($title)
        <h3 @class(['text-xl font-bold tracking-[-0.01em]', 'mt-2' => $eyebrow])>{{ $title }}</h3>
    @endif

    <div @class(['mt-4', 'text-canvas/75' => $inverted, 'text-muted' => ! $inverted])>
        {{ $slot }}
    </div>
</article>
