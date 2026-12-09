<?php

use App\Models\Course;
use App\Support\Seo\PageMeta;
use App\Support\Seo\Schema;
use Livewire\Component;

new class extends Component
{
    public Course $course;

    public bool $owns = false;

    public function mount(Course $course): void
    {
        $visible = $course->isPublished()
            || (auth()->check() && (auth()->id() === $course->owner_id || auth()->user()->isSuperadmin() || auth()->user()->hasEntitlement($course)));

        abort_unless($visible, 404);

        $this->course = $course->load(['items.build.owner', 'items.build.topic', 'topic', 'owner', 'prices']);
        $this->owns = auth()->check() && (auth()->user()->hasEntitlement($course) || $course->isOwnedBy(auth()->user()));

        PageMeta::share(
            $course->title.': Praxcamp',
            $course->summary,
            $course->isPublished() ? 'index, follow' : 'noindex, nofollow',
            $course->coverUrl(),
            'article',
            Schema::course($course, PageMeta::canonical()),
        );
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-8 md:px-6 md:py-12">
    <div class="grid gap-8 md:grid-cols-[1.25fr_1fr] md:items-start">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Home</a>
                <span class="text-subtle">/</span>
                <span class="chip">{{ $course->topic?->name }}</span>
                <x-ui.status-badge :status="$course->status" />
            </div>

            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">{{ $course->title }}</h1>
            <p class="text-base leading-relaxed text-muted md:text-lg">{{ $course->summary }}</p>

            <div class="flex flex-wrap items-center gap-3 text-sm text-muted">
                <span>{{ $course->level->label() }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $course->items->count() }} {{ \Illuminate\Support\Str::plural('Build', $course->items->count()) }}</span>
                <x-ui.access-badge :item="$course" />
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @php($first = $course->items->first()?->build)

                @if ($course->isFree())
                    @if ($first)
                        <x-ui.button href="{{ route('builds.show', $first) }}" wire:navigate class="w-auto">
                            Start with {{ $first->title }}
                        </x-ui.button>
                    @endif
                @elseif ($owns)
                    @if ($first)
                        <x-ui.button href="{{ route('builds.show', $first) }}" wire:navigate class="w-auto">
                            Start with {{ $first->title }}
                        </x-ui.button>
                    @endif
                @else
                    <livewire:buy-button
                        :sellable="$course"
                        :continue-url="$first ? route('builds.show', $first) : ''"
                        continue-label="Start this Course"
                    />
                @endif
            </div>

            @if ($course->isPaid() && $course->prices->isNotEmpty())
                <div class="flex flex-wrap gap-2 pt-2">
                    @foreach ($course->prices as $price)
                        <span class="chip"><x-money :amount-minor="$price->amount_minor" :currency="$price->currency" /></span>
                    @endforeach
                </div>
            @endif
        </div>

        <x-ui.cover :path="$course->cover_path" :topic="$course->topic" :alt="$course->title" />
    </div>

    @if ($course->intro)
        <section class="lesson mt-10">
            {!! \App\Support\Content\MarkdownRenderer::toHtml($course->intro) !!}
        </section>
    @endif

    <section class="mt-10">
        <h2 class="text-xl font-bold">Builds in this Course</h2>

        <div class="mt-4 space-y-3">
            @foreach ($course->items as $item)
                @php($build = $item->build)
                <article class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center" wire:key="course-item-{{ $item->id }}">
                    @if ($build->isPublished())
                        <a href="{{ route('builds.show', $build) }}" wire:navigate class="min-w-0 flex-1">
                            <h3 class="font-semibold">{{ $build->title }}</h3>
                            <p class="mt-1 text-sm text-muted">{{ $build->summary }}</p>
                            <p class="mt-1 text-xs text-muted">{{ $build->owner?->name }} · {{ $build->topic?->name }}</p>
                        </a>
                    @else
                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold">{{ $build->title }}</h3>
                            <p class="mt-1 text-sm text-muted">This Build is not published yet.</p>
                        </div>
                    @endif

                    <div class="flex shrink-0 items-center gap-2">
                        <x-ui.access-badge :item="$build" />
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
