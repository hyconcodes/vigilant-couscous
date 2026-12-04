@props(['data'])

@php
    $tone = $data['tone'] ?? 'note';

    [$classes, $label] = match ($tone) {
        'tip' => ['bg-mint-soft text-mint-ink', 'Tip'],
        'warning' => ['bg-amber-soft text-amber-ink', 'Warning'],
        default => ['bg-cyan-soft text-cyan-ink', 'Note'],
    };
@endphp

<aside class="rounded-control px-4 py-3 {{ $classes }}">
    <p class="text-xs font-bold uppercase tracking-wide">{{ $label }}</p>
    <div class="lesson mt-1 text-sm text-inherit">
        {!! \App\Support\Content\MarkdownRenderer::toHtml($data['markdown'] ?? '') !!}
    </div>
</aside>
