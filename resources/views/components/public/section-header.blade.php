@props(['title', 'lead' => null, 'eyebrow' => null, 'center' => false])

<div @class(['max-w-3xl', 'mx-auto text-center' => $center])>
    @if ($eyebrow)
        <span class="chip">{{ $eyebrow }}</span>
    @endif
    <h2 class="mt-3 text-[clamp(30px,4vw,44px)] font-bold leading-[1.1] tracking-[-0.02em]">
        {{ $title }}
    </h2>
    @if ($lead)
        <p class="mt-4 text-lg leading-relaxed text-muted">{{ $lead }}</p>
    @endif
</div>
