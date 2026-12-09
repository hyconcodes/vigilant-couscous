<?php

use App\Models\Path;
use App\Support\Content\ContentLink;
use App\Support\Discovery\PathProgress;
use App\Support\Seo\PageMeta;
use Livewire\Component;

new class extends Component
{
    public Path $path;

    public bool $owns = false;

    /** @var array{total: int, done: int, percent: int, completed_ids: list<int>, next: \App\Models\PathItem|null} */
    public array $progress = ['total' => 0, 'done' => 0, 'percent' => 0, 'completed_ids' => [], 'next' => null];

    public function mount(Path $path): void
    {
        abort_unless($path->isVisibleTo(auth()->user()), 404);

        $this->path = $path->load(['phases.items.itemable.topic', 'phases.items.itemable.owner', 'topic', 'owner', 'prices']);
        $this->owns = auth()->check() && (auth()->user()->hasEntitlement($path) || $path->isOwnedBy(auth()->user()));

        PageMeta::share(
            $path->title.': Praxcamp',
            $path->summary,
            $path->isPublished() ? 'index, follow' : 'noindex, nofollow',
            $path->coverUrl(),
            'article',
        );

        if (auth()->check()) {
            $this->progress = app(PathProgress::class)->for($this->path, auth()->user());
        }
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-8 md:px-6 md:py-12">
    <div class="grid gap-8 md:grid-cols-[1.25fr_1fr] md:items-start">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('explore') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Explore</a>
                <span class="text-subtle">/</span>
                <span class="chip">Path</span>
                <span class="chip">{{ $path->topic?->name }}</span>
                <x-ui.status-badge :status="$path->status" />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">{{ $path->title }}</h1>
                @if ($path->isZeroPath())
                    <x-ui.badge>Start here</x-ui.badge>
                @endif
            </div>
            <p class="text-base leading-relaxed text-muted md:text-lg">{{ $path->summary }}</p>

            <div class="rounded-control bg-brand-50 px-4 py-3 text-sm text-brand-fg">
                <span class="font-semibold">Goal:</span> {{ $path->goal }}
            </div>

            <div class="flex flex-wrap items-center gap-3 text-sm text-muted">
                <span>{{ $path->phases->count() }} {{ \Illuminate\Support\Str::plural('phase', $path->phases->count()) }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $path->totalMinutes() }} min</span>
                <span aria-hidden="true">·</span>
                <span>{{ $path->level->label() }}</span>
                <x-ui.access-badge :item="$path" />
            </div>

            @auth
                <div class="space-y-2">
                    <div class="flex items-center gap-3">
                        <div class="progress flex-1" role="progressbar" aria-label="Path progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percent'] }}">
                            <span style="width: {{ $progress['percent'] }}%"></span>
                        </div>
                        <span class="shrink-0 text-xs text-muted tabular-nums">{{ $progress['done'] }} of {{ $progress['total'] }} done</span>
                    </div>
                </div>
            @endauth

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @php($firstItem = $path->phases->flatMap->items->first())
                @php($nextItem = auth()->check() ? $progress['next'] : $firstItem)
                @php($nextContent = $nextItem?->itemable)
                @php($nextUrl = ContentLink::url($nextContent))
                @if ($path->isFree())
                    @if ($nextUrl)
                        <x-ui.button href="{{ $nextUrl }}" wire:navigate class="w-auto">
                            {{ $progress['done'] === 0 ? 'Start Path' : 'Continue' }}
                        </x-ui.button>
                    @else
                        <x-ui.badge tone="free">Path complete</x-ui.badge>
                    @endif
                @elseif ($owns)
                    @if ($nextUrl)
                        <x-ui.button href="{{ $nextUrl }}" wire:navigate class="w-auto">
                            {{ $progress['done'] === 0 ? 'Start Path' : 'Continue' }}
                        </x-ui.button>
                    @endif
                @else
                    <livewire:buy-button
                        :sellable="$path"
                        :continue-url="$nextUrl ?? ''"
                        continue-label="Start this Path"
                    />
                @endif

                @auth
                    @can('update', $path)
                        <x-ui.button href="{{ route('studio.paths.edit', $path) }}" wire:navigate variant="secondary" class="w-auto">
                            Edit
                        </x-ui.button>
                    @endcan
                @endauth
            </div>

            @if ($path->isPaid() && $path->prices->isNotEmpty())
                <div class="flex flex-wrap gap-2 pt-2">
                    @foreach ($path->prices as $price)
                        <span class="chip"><x-money :amount-minor="$price->amount_minor" :currency="$price->currency" /></span>
                    @endforeach
                </div>
            @endif
        </div>

        <x-ui.cover :path="$path->cover_path" :topic="$path->topic" :alt="$path->title" />
    </div>

    <section class="mt-10 space-y-4">
        @foreach ($path->phases as $phase)
            <article class="card p-5" wire:key="path-phase-{{ $phase->id }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="chip">Phase {{ $phase->position }}</span>
                    <h2 class="text-lg font-bold">{{ $phase->title }}</h2>
                </div>
                @if ($phase->description)
                    <p class="mt-1 text-sm text-muted">{{ $phase->description }}</p>
                @endif

                <div class="mt-4 space-y-2">
                    @foreach ($phase->items as $item)
                        @php($content = $item->itemable)
                        @php($url = ContentLink::url($content))
                        @php($completed = in_array($item->id, $progress['completed_ids'], true))
                        <div @class(['flex flex-col gap-2 rounded-control border p-3 sm:flex-row sm:items-center', 'border-mint-soft bg-mint-soft/40' => $completed, 'border-line bg-canvas' => ! $completed]) wire:key="path-item-{{ $item->id }}">
                            <span @class(['grid size-6 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-mint text-ink' => $completed, 'bg-chip text-muted' => ! $completed]) aria-hidden="true">
                                {{ $completed ? '✓' : $loop->iteration }}
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="chip">{{ ContentLink::typeLabel($content) }}</span>
                                    @if ($content && $url && $content->isPublished())
                                        <a href="{{ $url }}" wire:navigate class="font-semibold hover:underline">{{ $content->title }}</a>
                                    @else
                                        <span class="font-semibold">{{ $content?->title ?? 'Item unavailable' }}</span>
                                    @endif
                                    @if ($completed)
                                        <x-ui.badge tone="free">Done</x-ui.badge>
                                    @endif
                                    @if ($content)
                                        <x-ui.access-badge :item="$content" />
                                    @endif
                                </div>
                                @if ($item->why)
                                    <p class="mt-1 text-xs text-muted">{{ $item->why }}</p>
                                @endif
                            </div>

                            @if ($content)
                                <span class="shrink-0 text-xs text-muted">{{ $content->level?->label() }} · {{ $content->totalMinutes() }} min</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </article>
        @endforeach
    </section>
</div>
