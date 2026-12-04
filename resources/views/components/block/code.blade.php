@props(['data'])

@php
    $language = $data['language'] ?? 'text';
    $filename = $data['filename'] ?? null;
    $code = $data['code'] ?? '';
@endphp

<div class="overflow-hidden rounded-control border border-line" x-data="{ copied: false }">
    <div class="flex items-center justify-between gap-3 border-b border-line bg-chip px-3 py-2">
        <span class="truncate font-mono text-xs font-semibold text-ink">{{ $filename ?: $language }}</span>

        <button
            type="button"
            class="inline-flex min-h-9 items-center rounded-pill px-2.5 text-xs font-semibold text-muted transition hover:bg-canvas hover:text-ink"
            x-on:click="navigator.clipboard.writeText($refs.code.innerText); copied = true; setTimeout(() => copied = false, 1500)"
            aria-label="Copy code"
        >
            <span x-text="copied ? 'Copied' : 'Copy'">Copy</span>
        </button>
    </div>

    <pre class="ink-panel rounded-none" tabindex="0" role="region" aria-label="Code: {{ $language }}"><code x-ref="code">{{ $code }}</code></pre>
</div>
