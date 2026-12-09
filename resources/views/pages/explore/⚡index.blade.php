<?php

use App\Enums\AccessType;
use App\Enums\Level;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Topic;
use App\Support\Content\ContentLink;
use App\Support\Seo\PageMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    public string $topic = 'all';

    public string $level = 'all';

    public string $access = 'all';

    public string $type = 'all';

    public string $mentor = '';

    public string $duration = 'all';

    public string $sort = 'newest';

    public bool $showFilters = false;

    public function mount(): void
    {
        PageMeta::share(
            'Explore: Praxcamp',
            'Explore Builds, Courses, Playlists and Paths on Praxcamp. Filter by topic, level, price and mentor.',
        );
    }

    #[Computed]
    public function topics()
    {
        return Topic::query()->orderBy('position')->get();
    }

    /**
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function featured(): ?array
    {
        $zeroPath = Path::query()
            ->published()
            ->with(['topic', 'owner'])
            ->where('slug', Path::ZERO_SLUG)
            ->first();

        if ($zeroPath) {
            return $this->mapItem($zeroPath, 'path');
        }

        $build = Build::query()
            ->published()
            ->where('visibility', Visibility::Public->value)
            ->where('access', AccessType::Free->value)
            ->with(['topic', 'owner'])
            ->latest('published_at')
            ->first();

        return $build ? $this->mapItem($build, 'build') : null;
    }

    #[Computed]
    public function items()
    {
        $items = collect()
            ->merge(Build::query()->published()->where('visibility', Visibility::Public->value)->with(['topic', 'owner'])->get()->map(fn (Build $build) => $this->mapItem($build, 'build')))
            ->merge(Course::query()->published()->with(['topic', 'owner'])->get()->map(fn (Course $course) => $this->mapItem($course, 'course')))
            ->merge(Path::query()->published()->with(['topic', 'owner'])->get()->map(fn (Path $path) => $this->mapItem($path, 'path')))
            ->merge(Playlist::query()->published()->with(['topic', 'owner'])->get()->map(fn (Playlist $playlist) => $this->mapItem($playlist, 'playlist')));

        $search = Str::lower(trim($this->search));
        $mentor = Str::lower(trim($this->mentor));

        $items = $items->filter(function (array $item) use ($search, $mentor): bool {
            if ($search !== '' && ! Str::contains(Str::lower($item['title'].' '.$item['summary'].' '.$item['owner_name'].' '.$item['topic_name']), $search)) {
                return false;
            }

            if ($mentor !== '' && ! Str::contains(Str::lower((string) $item['owner_name']), $mentor)) {
                return false;
            }

            if ($this->topic !== 'all' && (string) $item['topic_id'] !== $this->topic) {
                return false;
            }

            if ($this->level !== 'all' && $item['level_value'] !== $this->level) {
                return false;
            }

            if ($this->access !== 'all' && (($this->access === 'free') !== $item['is_free'])) {
                return false;
            }

            if ($this->type !== 'all' && $item['type'] !== $this->type) {
                return false;
            }

            if ($this->duration !== 'all') {
                $minutes = $item['minutes'];

                $matches = match ($this->duration) {
                    'short' => $minutes < 60,
                    'medium' => $minutes >= 60 && $minutes <= 180,
                    'long' => $minutes > 180,
                    default => true,
                };

                if (! $matches) {
                    return false;
                }
            }

            return true;
        });

        $sorted = match ($this->sort) {
            'shortest' => $items->sortBy('minutes'),
            'longest' => $items->sortByDesc('minutes'),
            'oldest' => $items->sortBy('published_at'),
            default => $items->sortByDesc('published_at'),
        };

        return $sorted->values()->take(60);
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function sections(): array
    {
        return $this->items
            ->groupBy(fn (array $item): int => (int) ($item['topic_id'] ?? 0))
            ->map(function ($group): array {
                $first = $group->first();

                return [
                    'topic_id' => $first['topic_id'],
                    'topic_name' => $first['topic_name'],
                    'items' => $group->take(3)->values()->all(),
                    'count' => $group->count(),
                ];
            })
            ->values()
            ->all();
    }

    #[Computed]
    public function activeFilterCount(): int
    {
        return collect([
            $this->topic !== 'all',
            $this->level !== 'all',
            $this->access !== 'all',
            $this->type !== 'all',
            trim($this->mentor) !== '',
            $this->duration !== 'all',
            $this->sort !== 'newest',
        ])->filter()->count();
    }

    #[Computed]
    public function hasActiveFilters(): bool
    {
        return trim($this->search) !== '' || $this->activeFilterCount > 0;
    }

    public function showTopic(int $topicId): void
    {
        $this->topic = (string) $topicId;
        $this->showFilters = false;
    }

    public function toggleFilters(): void
    {
        $this->showFilters = ! $this->showFilters;
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'topic', 'level', 'access', 'type', 'mentor', 'duration', 'sort', 'showFilters');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapItem(Model $item, string $type): array
    {
        return [
            'id' => $item->id,
            'type' => $type,
            'type_label' => ucfirst($type),
            'title' => $item->title,
            'summary' => $item->summary,
            'url' => ContentLink::url($item),
            'topic_id' => $item->topic_id,
            'topic_name' => $item->topic?->name ?? 'General',
            'topic_model' => $item->topic,
            'level_value' => $item->level?->value,
            'level_label' => $item->level?->label(),
            'is_free' => $item->isFree(),
            'price' => $item->priceFor(auth()->user()?->preferred_currency),
            'owner_name' => $item->owner?->name ?? 'Praxcamp',
            'owner' => $item->owner,
            'cover_path' => $item->cover_path,
            'minutes' => ContentLink::totalMinutes($item),
            'published_at' => $item->published_at,
            'model' => $item,
            'is_zero_path' => $item instanceof Path && $item->isZeroPath(),
        ];
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="max-w-2xl space-y-2">
            <span class="chip">Explore</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">Find your next Build.</h1>
            <p class="text-muted">Start with what is published now. Filter when you want to narrow it down.</p>
        </div>

        <div class="relative w-full md:w-80">
            <label for="explore-search" class="sr-only">Search content</label>
            <svg class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-subtle" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <path d="m20 20-4-4"></path>
            </svg>
            <input
                id="explore-search"
                type="search"
                wire:model.live.debounce.300ms="search"
                class="field pl-9"
                placeholder="Search titles, topics or mentors"
            >
        </div>
    </div>

    <div class="mt-5 flex gap-2 overflow-x-auto pb-1" aria-label="Filter by topic">
        <button type="button" wire:click="$set('topic', 'all')" @class(['chip shrink-0', 'chip-on' => $topic === 'all']) aria-pressed="{{ $topic === 'all' ? 'true' : 'false' }}">
            All topics
        </button>
        @foreach ($this->topics as $option)
            <button type="button" wire:click="$set('topic', '{{ $option->id }}')" wire:key="topic-chip-{{ $option->id }}" @class(['chip shrink-0', 'chip-on' => $topic === (string) $option->id]) aria-pressed="{{ $topic === (string) $option->id ? 'true' : 'false' }}">
                {{ $option->name }}
            </button>
        @endforeach
    </div>

    <div class="mt-2 flex flex-wrap items-center gap-2">
        <button type="button" wire:click="$set('level', 'all')" @class(['chip', 'chip-on' => $level === 'all']) aria-pressed="{{ $level === 'all' ? 'true' : 'false' }}">
            All levels
        </button>
        @foreach (Level::cases() as $option)
            <button type="button" wire:click="$set('level', '{{ $option->value }}')" @class(['chip', 'chip-on' => $level === $option->value]) aria-pressed="{{ $level === $option->value ? 'true' : 'false' }}">
                {{ $option->label() }}
            </button>
        @endforeach

        <button type="button" wire:click="toggleFilters" class="chip gap-1.5">
            Filters
            @if ($this->activeFilterCount > 0)
                <span class="rounded-pill bg-brand-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $this->activeFilterCount }}</span>
            @endif
        </button>

        @if ($this->hasActiveFilters)
            <button type="button" wire:click="resetFilters" class="ml-1 text-sm font-medium text-brand-fg hover:underline">Clear all</button>
        @endif
    </div>

    @if ($this->hasActiveFilters)
        <div class="mt-8 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Results</h2>
                <p class="text-sm text-muted tabular-nums">{{ $this->items->count() }} {{ Str::plural('item', $this->items->count()) }}</p>
            </div>
            <button type="button" wire:click="resetFilters" class="text-sm font-medium text-brand-fg hover:underline">Clear filters</button>
        </div>

        @if ($this->items->isEmpty())
            <div class="card mt-5 p-8 text-center">
                <h2 class="text-lg font-bold">No results</h2>
                <p class="mt-1 text-sm text-muted">Try a different search, topic or level.</p>
                <div class="mt-4">
                    <x-ui.button type="button" wire:click="resetFilters" variant="secondary" class="mx-auto md:w-auto">Clear filters</x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($this->items as $item)
                    <x-ui.content-card :item="$item" />
                @endforeach
            </div>
        @endif
    @else
        @if ($this->featured)
            @php($featured = $this->featured)
            <a href="{{ $featured['url'] }}" wire:navigate class="group relative mt-6 block overflow-hidden rounded-card bg-code">
                <x-ui.cover
                    :path="$featured['cover_path']"
                    :topic="$featured['topic_model']"
                    :alt="$featured['title']"
                    :fill="true"
                    :label="false"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-code via-code/65 to-code/10"></div>

                <div class="relative flex min-h-[320px] flex-col justify-end p-5 md:min-h-[420px] md:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-pill bg-code/60 px-3 py-1 text-xs font-semibold text-code-fg backdrop-blur">
                            {{ $featured['is_zero_path'] ? 'Start here' : 'Featured' }}
                        </span>
                        <span class="text-xs font-medium uppercase tracking-wide text-code-fg/70">{{ $featured['type_label'] }}</span>
                    </div>

                    <h2 class="mt-3 max-w-3xl text-3xl font-extrabold leading-[1.08] tracking-[-0.01em] text-code-fg md:text-5xl">
                        {{ $featured['title'] }}
                    </h2>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-code-fg/80 md:text-base">
                        {{ $featured['summary'] }}
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-code-fg/75">
                        <span class="flex items-center gap-2">
                            <x-ui.avatar :user="$featured['owner']" size="size-8" />
                            {{ $featured['owner_name'] }}
                        </span>
                        @if ($featured['level_label'])
                            <span aria-hidden="true">·</span>
                            <span>{{ $featured['level_label'] }}</span>
                        @endif
                        <span aria-hidden="true">·</span>
                        <span class="tabular-nums">{{ $featured['minutes'] }} min</span>
                        <x-ui.access-badge :item="$featured['model']" />
                    </div>

                    <span class="mt-5 inline-flex h-11 w-auto self-start items-center justify-center rounded-control bg-brand-600 px-5 text-[15px] font-semibold text-white shadow-cta transition group-hover:bg-brand-700">
                        Open {{ $featured['type_label'] }}
                    </span>
                </div>
            </a>
        @endif

        @if ($this->items->isEmpty())
            <div class="card mt-8 p-8 text-center">
                <h2 class="text-lg font-bold">Nothing is published yet</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-muted">
                    Builds, Courses, Paths and Playlists will appear here as mentors publish them.
                </p>
                <div class="mt-4 flex justify-center">
                    @auth
                        <x-ui.button href="{{ route('quiz.show') }}" wire:navigate class="w-auto">Take the quiz</x-ui.button>
                    @else
                        <x-ui.button href="{{ route('register') }}" class="w-auto">Get started</x-ui.button>
                    @endauth
                </div>
            </div>
        @else
            @foreach ($this->sections as $section)
                <section class="mt-10">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-bold md:text-2xl">Start with {{ $section['topic_name'] }}</h2>
                            <p class="text-sm text-muted tabular-nums">{{ $section['count'] }} {{ Str::plural('item', $section['count']) }}</p>
                        </div>
                        @if ($section['topic_id'])
                            <button type="button" wire:click="showTopic({{ $section['topic_id'] }})" class="text-sm font-medium text-brand-fg hover:underline">
                                View all
                            </button>
                        @endif
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($section['items'] as $item)
                            <x-ui.content-card :item="$item" />
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif
    @endif

    @if ($showFilters)
        <button type="button" class="fixed inset-0 z-50 bg-scrim" wire:click="toggleFilters" aria-label="Close filters"></button>

        <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="filters-title">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="filters-title" class="text-lg font-bold">Filters</h2>
                    <p class="mt-1 text-sm text-muted">Narrow the list without hiding it behind a form.</p>
                </div>
                <button type="button" wire:click="toggleFilters" class="text-sm font-medium text-muted hover:text-fg">Close</button>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="explore-type" class="block text-sm font-medium text-fg">Type</label>
                    <select id="explore-type" wire:model.live="type" class="field mt-1.5">
                        <option value="all">Everything</option>
                        <option value="build">Builds</option>
                        <option value="course">Courses</option>
                        <option value="path">Paths</option>
                        <option value="playlist">Playlists</option>
                    </select>
                </div>

                <div>
                    <label for="explore-access" class="block text-sm font-medium text-fg">Price</label>
                    <select id="explore-access" wire:model.live="access" class="field mt-1.5">
                        <option value="all">Free and paid</option>
                        <option value="free">Free</option>
                        <option value="paid">Paid</option>
                    </select>
                </div>

                <div>
                    <label for="explore-duration" class="block text-sm font-medium text-fg">Duration</label>
                    <select id="explore-duration" wire:model.live="duration" class="field mt-1.5">
                        <option value="all">Any length</option>
                        <option value="short">Under 1 hour</option>
                        <option value="medium">1–3 hours</option>
                        <option value="long">3+ hours</option>
                    </select>
                </div>

                <div>
                    <label for="explore-sort" class="block text-sm font-medium text-fg">Sort</label>
                    <select id="explore-sort" wire:model.live="sort" class="field mt-1.5">
                        <option value="newest">Newest</option>
                        <option value="oldest">Oldest</option>
                        <option value="shortest">Shortest</option>
                        <option value="longest">Longest</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="explore-mentor" class="block text-sm font-medium text-fg">Mentor</label>
                    <input id="explore-mentor" type="text" wire:model.live.debounce.300ms="mentor" class="field mt-1.5" placeholder="Search a mentor name">
                </div>
            </div>

            <div class="mt-5 flex flex-wrap gap-2">
                <x-ui.button type="button" wire:click="resetFilters" variant="secondary" class="w-auto">Clear</x-ui.button>
                <x-ui.button type="button" wire:click="toggleFilters" class="w-auto">Show results</x-ui.button>
            </div>
        </div>
    @endif
</div>
