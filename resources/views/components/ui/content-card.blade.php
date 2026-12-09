@props(['item'])

<a
    href="{{ $item['url'] }}"
    wire:navigate
    wire:key="{{ $item['type'] }}-{{ $item['id'] }}"
    class="group card overflow-hidden transition hover:shadow-lift"
>
    <div class="relative">
        <x-ui.cover
            :path="$item['cover_path']"
            :topic="$item['topic_model']"
            :alt="$item['title']"
            class="rounded-none"
        />

        @if ($item['level_label'])
            <span class="absolute left-3 top-3">
                <x-ui.badge>{{ $item['level_label'] }}</x-ui.badge>
            </span>
        @endif

        <span class="absolute right-3 top-3">
            <x-ui.access-badge :item="$item['model']" />
        </span>

        <span class="absolute bottom-3 right-3 rounded-pill bg-code/75 px-2.5 py-1 text-xs font-semibold text-code-fg backdrop-blur tabular-nums">
            {{ $item['minutes'] }} min
        </span>
    </div>

    <div class="p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-subtle">
            {{ $item['type_label'] }} · {{ $item['topic_name'] }}
        </p>
        <h3 class="mt-1 line-clamp-2 text-base font-bold">{{ $item['title'] }}</h3>
        <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $item['summary'] }}</p>

        <div class="mt-4 flex items-center gap-2">
            @if ($item['owner'])
                <x-ui.avatar :user="$item['owner']" size="size-7" />
            @endif
            <span class="truncate text-xs text-muted">By {{ $item['owner_name'] }}</span>
        </div>
    </div>
</a>
