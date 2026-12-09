<?php

use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Showcase;
use App\Support\Seo\PageMeta;
use App\Support\Seo\Schema;
use Livewire\Component;

new class extends Component
{
    public Build $build;

    public bool $enrolled = false;

    public ?int $nextStepPosition = null;

    public int $completedSteps = 0;

    public bool $buildCompleted = false;

    public bool $owns = false;

    public ?Showcase $showcase = null;

    public function mount(Build $build): void
    {
        abort_unless($build->isVisibleTo(auth()->user()), 404);

        $this->build = $build->load(['steps', 'topic', 'owner', 'prices']);

        $isIndexable = $build->isPublished() && $build->visibility === Visibility::Public;

        PageMeta::share(
            $build->title.': Praxcamp',
            $build->summary,
            $isIndexable ? 'index, follow' : 'noindex, nofollow',
            $build->coverUrl(),
            'article',
            Schema::course($build, PageMeta::canonical()),
        );

        if (auth()->check()) {
            $user = auth()->user();
            $this->owns = $user->hasEntitlement($build) || $build->isOwnedBy($user);
            $this->enrolled = $build->enrollments()->where('user_id', $user->id)->exists();
            $this->nextStepPosition = $build->nextIncompleteStepFor($user)?->position;
            $this->completedSteps = count($build->completedStepIdsFor($user));
            $this->buildCompleted = $this->completedSteps >= $build->steps->count();
            $this->showcase = Showcase::query()
                ->where('user_id', $user->id)
                ->where('build_id', $build->id)
                ->first();
        }
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-8 md:px-6 md:py-12">
    <div class="grid gap-8 md:grid-cols-[1.25fr_1fr] md:items-start">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Home</a>
                <span class="text-subtle">/</span>
                <span class="chip">{{ $build->topic?->name }}</span>
                <x-ui.status-badge :status="$build->status" />
                @if ($build->origin === \App\Enums\BuildOrigin::AiLearner)
                    <x-ui.badge tone="ai">AI-generated</x-ui.badge>
                @elseif ($build->ai_assisted)
                    <x-ui.badge tone="ai">AI-assisted</x-ui.badge>
                @endif
            </div>

            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em] md:text-[40px]">{{ $build->title }}</h1>
            <p class="text-base leading-relaxed text-muted md:text-lg">{{ $build->summary }}</p>

            <div class="flex flex-wrap items-center gap-3 text-sm text-muted">
                <span>{{ $build->level->label() }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $build->steps->count() }} {{ \Illuminate\Support\Str::plural('Step', $build->steps->count()) }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $build->totalMinutes() }} min</span>
                <x-ui.access-badge :item="$build" />
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                @php($firstPreview = $build->steps->firstWhere('is_free_preview', true))

                @auth
                    @if ($enrolled)
                        @if ($nextStepPosition)
                            <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $nextStepPosition]) }}" wire:navigate class="w-auto">
                                Continue
                            </x-ui.button>
                            <p class="text-sm text-muted tabular-nums">{{ $completedSteps }} of {{ $build->steps->count() }} Steps done</p>
                        @else
                            <x-ui.button href="{{ route('learn.show', $build) }}" wire:navigate variant="secondary" class="w-auto">
                                Review Build
                            </x-ui.button>
                            <x-ui.badge :tone="$buildCompleted ? 'free' : 'locked'">
                                {{ $buildCompleted ? 'Completed' : 'Preview complete' }}
                            </x-ui.badge>
                        @endif

                        @if ($buildCompleted)
                            @if ($showcase?->isPublished())
                                <x-ui.button href="{{ route('portfolio.showcase', ['user' => auth()->user()->username, 'showcase' => $showcase]) }}" wire:navigate class="w-auto">
                                    View Showcase
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('showcases.edit', $build) }}" wire:navigate class="w-auto">
                                    {{ $showcase ? 'Edit Showcase' : 'Create Showcase' }}
                                </x-ui.button>
                            @endif
                        @endif
                    @endif
                @endauth

                @if (! $enrolled)
                    @if ($build->isFree())
                        <x-ui.button href="{{ route('learn.show', $build) }}" wire:navigate class="w-auto">
                            Start learning
                        </x-ui.button>
                    @elseif ($owns)
                        <x-ui.button href="{{ route('learn.show', $build) }}" wire:navigate class="w-auto">
                            Start learning
                        </x-ui.button>
                    @else
                        @if ($firstPreview)
                            <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $firstPreview->position]) }}" wire:navigate variant="secondary" class="w-auto">
                                Preview the free Steps
                            </x-ui.button>
                        @endif

                        <livewire:buy-button :sellable="$build" :continue-url="route('learn.show', $build)" />
                    @endif
                @endif

                @auth
                    @can('preview', $build)
                        @if ($build->origin !== \App\Enums\BuildOrigin::AiLearner)
                            <x-ui.button href="{{ route('studio.builds.edit', $build) }}" wire:navigate variant="secondary" class="w-auto">
                                Edit
                            </x-ui.button>
                        @endif
                    @endcan
                @endauth
            </div>

            @if ($build->isPaid() && $build->prices->isNotEmpty())
                <div class="flex flex-wrap gap-2 pt-2">
                    @foreach ($build->prices as $price)
                        <span class="chip">
                            <x-money :amount-minor="$price->amount_minor" :currency="$price->currency" />
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" />
    </div>

    <section class="mt-10 grid gap-6 md:grid-cols-[1.25fr_1fr]">
        <div class="card p-5 md:p-6">
            <h2 class="text-lg font-bold">Steps</h2>
            <p class="mt-1 text-sm text-muted">The Build is made of small, ordered Steps.</p>

            <ol class="rail mt-5">
                @foreach ($build->steps as $step)
                    @php($locked = $build->isPaid() && ! $step->is_free_preview && ! $owns && ! (auth()->check() && (auth()->id() === $build->owner_id || auth()->user()->isSuperadmin())))
                    <li class="rail-item" data-state="{{ $loop->first ? 'current' : 'todo' }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $step->title }}</span>
                            @if ($step->is_free_preview)
                                <x-ui.badge tone="free">Free preview</x-ui.badge>
                            @endif
                            @if ($locked)
                                <x-ui.badge tone="locked">Locked</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-0.5 text-sm text-muted">{{ $step->est_minutes }} min</p>
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="card p-5 md:p-6">
            @if ($build->origin === \App\Enums\BuildOrigin::AiLearner)
                <h2 class="text-lg font-bold">Private AI Build</h2>
                <p class="mt-3 text-sm text-muted">
                    This Build was generated for you. It is private, never listed and never sold.
                    Your Checkpoint answers are yours; publish a Showcase when you finish.
                </p>
            @else
                <h2 class="text-lg font-bold">Mentor</h2>
                <div class="mt-3 flex items-center gap-3">
                    <x-ui.avatar :user="$build->owner" size="size-10" />
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $build->owner->name }}</p>
                        <p class="truncate text-sm text-muted">&#64;{{ $build->owner->username }}</p>
                    </div>
                </div>

                <p class="mt-4 text-sm text-muted">
                    This Build is published by an approved Mentor. Every Showcase based on it is learner-documented.
                </p>
            @endif
        </div>
    </section>
</div>
