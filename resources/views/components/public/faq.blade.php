@props(['items' => [], 'openFirst' => false])

<div class="divide-y divide-line border-y border-line">
    @foreach ($items as $item)
        <details @if ($openFirst && $loop->first) open @endif class="group">
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-4 text-left font-semibold text-fg">
                <span>{{ $item['q'] }}</span>
                <span class="text-xl leading-none text-brand-fg transition group-open:rotate-45" aria-hidden="true">+</span>
            </summary>
            <p class="pb-5 pr-8 text-sm leading-relaxed text-muted">{{ $item['a'] }}</p>
        </details>
    @endforeach
</div>
