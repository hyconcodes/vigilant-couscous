<?php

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

    public function resetFilters(): void
    {
        $this->reset('search', 'topic', 'level', 'access', 'type', 'mentor', 'duration', 'sort');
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
            'owner_name' => $item->owner?->name,
            'cover_path' => $item->cover_path,
            'minutes' => ContentLink::totalMinutes($item),
            'published_at' => $item->published_at,
        ];
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="max-w-2xl space-y-2">
        <span class="chip">Explore</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">Find your next Build.</h1>
        <p class="text-muted">Search Paths, Courses, Builds and Playlists by topic, level, price and mentor.</p>
    </div>

    <div class="card mt-6 p-4 md:p-5">
        <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label for="explore-search" class="block text-sm font-medium text-fg">Search</label>
                <input
                    id="explore-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    class="field mt-1.5"
                    placeholder="Search titles, topics or mentors"
                >
            </div>

            <div>
                <label for="explore-topic" class="block text-sm font-medium text-fg">Topic</label>
                <select id="explore-topic" wire:model.live="topic" class="field mt-1.5">
                    <option value="all">All topics</option>
                    @foreach ($this->topics as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>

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
                <label for="explore-level" class="block text-sm font-medium text-fg">Level</label>
                <select id="explore-level" wire:model.live="level" class="field mt-1.5">
                    <option value="all">All levels</option>
                    @foreach (Level::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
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

            <div class="lg:col-span-2">
                <label for="explore-mentor" class="block text-sm font-medium text-fg">Mentor</label>
                <input id="explore-mentor" type="text" wire:model.live.debounce.300ms="mentor" class="field mt-1.5" placeholder="Search a mentor name">
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-muted">{{ $this->items->count() }} {{ \Illuminate\Support\Str::plural('result', $this->items->count()) }}</p>
            <button type="button" wire:click="resetFilters" class="text-sm font-medium text-brand-fg hover:underline">Clear filters</button>
        </div>
    </div>

    @if ($this->items->isEmpty())
        <div class="card mt-6 p-8 text-center">
            <h2 class="text-lg font-bold">Nothing matches yet</h2>
            <p class="mt-1 text-sm text-muted">Try fewer filters, or clear them to see everything.</p>
            <div class="mt-4">
                <x-ui.button type="button" wire:click="resetFilters" variant="secondary" class="mx-auto md:w-auto">Clear filters</x-ui.button>
            </div>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($this->items as $item)
                <a href="{{ $item['url'] }}" wire:navigate wire:key="{{ $item['type'] }}-{{ $item['id'] }}" class="card overflow-hidden transition hover:shadow-lift">
                    <x-ui.cover :path="$item['cover_path']" :topic="$item['topic_model']" :alt="$item['title']" class="rounded-none" />

                    <div class="space-y-3 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="chip">{{ $item['type_label'] }}</span>
                            @if ($item['is_free'])
                                <x-ui.badge tone="free">Free</x-ui.badge>
                            @elseif ($item['price'])
                                <x-ui.badge tone="paid">
                                    <x-money :amount-minor="$item['price']->amount_minor" :currency="$item['price']->currency" />
                                </x-ui.badge>
                            @else
                                <x-ui.badge tone="paid">Paid</x-ui.badge>
                            @endif
                        </div>

                        <div>
                            <h2 class="line-clamp-2 font-bold">{{ $item['title'] }}</h2>
                            <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $item['summary'] }}</p>
                        </div>

                        <p class="text-xs text-muted">
                            {{ $item['topic_name'] }}
                            @if ($item['level_label'])
                                · {{ $item['level_label'] }}
                            @endif
                            · {{ $item['minutes'] }} min
                        </p>

                        <p class="text-xs text-muted">By {{ $item['owner_name'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
