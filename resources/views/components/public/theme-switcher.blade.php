@props(['initial' => 'system'])

<div role="group" aria-label="Appearance" class="inline-flex rounded-control bg-chip p-1">
    @foreach (['light' => 'Light', 'dark' => 'Dark', 'system' => 'System'] as $value => $label)
        <button
            type="button"
            data-theme-set="{{ $value }}"
            aria-pressed="{{ $initial === $value ? 'true' : 'false' }}"
            class="min-h-9 rounded-control px-2.5 text-xs font-semibold text-muted transition hover:text-fg aria-pressed:bg-raised aria-pressed:text-fg aria-pressed:shadow-soft"
        >
            {{ $label }}
        </button>
    @endforeach
</div>
