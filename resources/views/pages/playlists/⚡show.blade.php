<?php

use App\Models\Playlist;
use App\Support\Content\ContentLink;
use App\Support\Seo\PageMeta;
use Livewire\Component;

new class extends Component
{
    public Playlist $playlist;

    public bool $hasAccess = false;

    public function mount(Playlist $playlist): void
    {
        abort_unless($playlist->isVisibleTo(auth()->user()), 404);

        $this->playlist = $playlist->load(['items.itemable.topic', 'items.itemable.owner', 'topic', 'owner']);
        $this->hasAccess = $playlist->access === \App\Enums\AccessType::Free
            || (auth()->check() && auth()->user()->canAccessContent($playlist));

        PageMeta::share(
            $playlist->title.': Praxcamp',
            $playlist->summary,
            $playlist->isPublished() ? 'index, follow' : 'noindex, nofollow',
            $playlist->coverUrl(),
            'article',
        );
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-8 md:px-6 md:py-12">
    <div class="grid gap-8 md:grid-cols-[1.25fr_1fr] md:items-start">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('explore') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Explore</a>
                <span class="text-subtle">/</span>
                <span class="chip">Playlist</span>
                @if ($playlist->topic)
                    <span class="chip">{{ $playlist->topic->name }}</span>
                @endif
                <x-ui.status-badge :status="$playlist->status" />
            </div>

            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">{{ $playlist->title }}</h1>
            <p class="text-base leading-relaxed text-muted md:text-lg">{{ $playlist->summary }}</p>

            <div class="flex flex-wrap items-center gap-3 text-sm text-muted">
                <span>{{ $playlist->items->count() }} {{ \Illuminate\Support\Str::plural('item', $playlist->items->count()) }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $playlist->totalMinutes() }} min</span>
                @if ($playlist->level)
                    <span aria-hidden="true">·</span>
                    <span>{{ $playlist->level->label() }}</span>
                @endif
                <x-ui.access-badge :item="$playlist" />
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @php($first = $playlist->items->first()?->itemable)
                @php($firstUrl = ContentLink::url($first))
                @if ($hasAccess && $firstUrl)
                    <x-ui.button href="{{ $firstUrl }}" wire:navigate class="w-auto">
                        Start with {{ ContentLink::typeLabel($first) }}
                    </x-ui.button>
                @elseif (! $hasAccess)
                    <x-ui.button href="#paywall" class="w-auto">Unlock with a pass</x-ui.button>
                    <p class="text-sm text-muted">A pass unlocks this Playlist and every other published item.</p>
                @endif

                @auth
                    @can('update', $playlist)
                        <x-ui.button href="{{ route('studio.playlists.edit', $playlist) }}" wire:navigate variant="secondary" class="w-auto">
                            Edit
                        </x-ui.button>
                    @endcan
                @endauth
            </div>

        </div>

        <x-ui.cover :path="$playlist->cover_path" :topic="$playlist->topic" :alt="$playlist->title" />
    </div>

    @if ($playlist->description)
        <section class="lesson mt-10">
            {!! \App\Support\Content\MarkdownRenderer::toHtml($playlist->description) !!}
        </section>
    @endif

    <section class="mt-10">
        <h2 class="text-xl font-bold">In this Playlist</h2>

        <div class="mt-4 space-y-3">
            @foreach ($playlist->items as $item)
                @php($content = $item->itemable)
                @php($url = ContentLink::url($content))
                <article class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center" wire:key="playlist-item-{{ $item->id }}">
                    @if ($content && $url && $content->isPublished())
                        <a href="{{ $url }}" wire:navigate class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="chip">{{ ContentLink::typeLabel($content) }}</span>
                                <h3 class="font-semibold">{{ $content->title }}</h3>
                                <x-ui.access-badge :item="$content" />
                            </div>
                            <p class="mt-1 text-sm text-muted">{{ $content->summary }}</p>
                            @if ($item->note)
                                <p class="mt-2 text-xs text-muted">{{ $item->note }}</p>
                            @endif
                        </a>
                    @else
                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold">
                                {{ $content?->status === \App\Enums\BuildStatus::Suspended ? 'Item unavailable' : ($content?->title ?? 'Item unavailable') }}
                            </h3>
                            <p class="mt-1 text-sm text-muted">
                                {{ $content?->status === \App\Enums\BuildStatus::Suspended ? 'This item is not available right now.' : 'This item is not published.' }}
                            </p>
                        </div>
                    @endif

                    @if ($content)
                        <span class="shrink-0 text-xs text-muted">{{ $content->topic?->name }}</span>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    @unless ($hasAccess)
        <div id="paywall" class="mt-6 scroll-mt-20">
            <x-ui.paywall-sheet />
        </div>
    @endunless
</div>
