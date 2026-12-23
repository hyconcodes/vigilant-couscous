<?php

use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\PersonalPlaylist;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $playlistTitle = '';

    #[Computed]
    public function activePass()
    {
        return auth()->user()->activePass();
    }

    #[Computed]
    public function generated()
    {
        return AiGeneration::query()
            ->where('user_id', auth()->id())
            ->whereIn('kind', [AiGenerationKind::LearnerBuild, AiGenerationKind::JobPlan])
            ->where('status', AiGenerationStatus::Succeeded)
            ->whereNotNull('subject_type')
            ->with('subject')
            ->latest()
            ->take(8)
            ->get()
            ->filter(fn (AiGeneration $generation): bool => $generation->subject !== null)
            ->values();
    }

    #[Computed]
    public function enrollments()
    {
        return auth()->user()
            ->enrollments()
            ->with('enrollable')
            ->latest('updated_at')
            ->take(3)
            ->get()
            ->filter(fn ($enrollment): bool => $enrollment->enrollable instanceof Build
                && $enrollment->enrollable->status !== \App\Enums\BuildStatus::Suspended)
            ->values();
    }

    /**
     * @return array{in_progress: int, pinned: int, drafts: int}
     */
    #[Computed]
    public function stats(): array
    {
        $user = auth()->user();

        return [
            'in_progress' => $user->enrollments()
                ->whereNull('completed_at')
                ->where('enrollable_type', Build::class)
                ->count(),
            'pinned' => $user->pinnedBuilds()->count(),
            'drafts' => AiGeneration::query()
                ->where('user_id', $user->id)
                ->whereIn('kind', [AiGenerationKind::LearnerBuild, AiGenerationKind::JobPlan])
                ->where('status', AiGenerationStatus::Succeeded)
                ->whereNotNull('subject_type')
                ->with('subject')
                ->get()
                ->filter(fn (AiGeneration $generation): bool => $generation->subject !== null && ! $generation->subject->isPublished())
                ->count(),
        ];
    }

    #[Computed]
    public function showcases()
    {
        return auth()->user()
            ->showcases()
            ->with('build.topic')
            ->latest('updated_at')
            ->take(6)
            ->get();
    }

    /**
     * Builds the learner pinned to their dashboard.
     */
    #[Computed]
    public function pinned()
    {
        return auth()->user()
            ->pinnedBuilds()
            ->with(['topic', 'steps'])
            ->get();
    }

    #[Computed]
    public function playlists()
    {
        return auth()->user()
            ->personalPlaylists()
            ->withCount('items')
            ->get();
    }

    public function createPlaylist(): void
    {
        $validated = $this->validate([
            'playlistTitle' => ['required', 'string', 'max:80'],
        ]);

        if (auth()->user()->personalPlaylists()->count() >= \App\Actions\Learning\SaveBuildToPlaylist::PLAYLIST_LIMIT) {
            $this->addError('playlistTitle', 'You have reached the playlist limit. Delete one first.');

            return;
        }

        $playlist = auth()->user()->personalPlaylists()->create([
            'title' => trim($validated['playlistTitle']),
        ]);

        $this->reset('playlistTitle');
        unset($this->playlists);

        $this->dispatch('toast', type: 'success', message: '“'.$playlist->title.'” created.');
    }

    #[Computed]
    public function needsStartingPointQuiz(): bool
    {
        $user = auth()->user();

        return $user->role === \App\Enums\Role::Learner
            && $user->quizAttempts()->doesntExist();
    }
};
?>

@php($stats = $this->stats)

<div class="mx-auto max-w-[860px] px-4 py-6 md:px-6 md:py-10">
    <div class="space-y-2">
        <span class="chip">{{ auth()->user()->role->label() }}</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">
            Hi, {{ auth()->user()->name }}.
        </h1>
        <p class="max-w-2xl text-muted">
            This is your learning home. Your Builds, progress and Showcases will appear here as you start them.
        </p>
    </div>

    @if ($this->needsStartingPointQuiz)
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 border border-brand-100 p-5">
            <div class="min-w-0">
                <p class="font-bold">Take your starting-point quiz</p>
                <p class="mt-1 text-sm text-muted">
                    Tell us what you want to learn and we will point you at a starting Path. It takes about a minute.
                </p>
            </div>
            <x-ui.button href="{{ route('quiz.show') }}" wire:navigate class="w-auto">Start the quiz</x-ui.button>
        </div>
    @endif

    <div class="mt-6 grid grid-cols-3 gap-3">
        @foreach ([
            ['value' => $stats['in_progress'], 'label' => 'In progress'],
            ['value' => $stats['pinned'], 'label' => 'Pinned'],
            ['value' => $stats['drafts'], 'label' => 'Drafts'],
        ] as $stat)
            <div class="card px-4 py-3">
                <p class="text-2xl font-bold leading-none tabular-nums">{{ $stat['value'] }}</p>
                <p class="mt-1 text-xs font-medium text-muted">{{ $stat['label'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="card mt-4 flex flex-wrap items-center justify-between gap-3 p-5">
        <div>
            <p class="font-bold">Your pass</p>
            <p class="mt-1 text-sm text-muted">Pick up where you left off. Your Showcases and Portfolio stay yours, always.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.pass-status :pass="$this->activePass" :show-empty="true" />
            <x-ui.button href="{{ route('pricing') }}" wire:navigate variant="secondary" class="w-auto">See passes</x-ui.button>
        </div>
    </div>

    <section class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold">Continue learning</h2>
                <p class="text-sm text-muted">Pick up where you left off.</p>
            </div>
            @if ($this->enrollments->isNotEmpty())
                <span class="chip">{{ $this->enrollments->count() }} recent</span>
            @endif
        </div>

        @if ($this->enrollments->isEmpty())
            <div class="card mt-4 p-5">
                <p class="rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Nothing in progress yet. Your first Build is free — pick one and start.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('explore') }}" wire:navigate variant="secondary" class="w-full md:w-full">
                        Explore Builds
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($this->enrollments as $enrollment)
                    @php($build = $enrollment->enrollable)
                    @php($nextStep = $build->nextIncompleteStepFor(auth()->user()))
                    @php($completed = count($build->completedStepIdsFor(auth()->user())))
                    @php($total = max(1, $build->steps->count()))
                    @php($percent = (int) round($completed / $total * 100))

                    <article class="card relative isolate overflow-hidden" wire:key="enrollment-{{ $enrollment->id }}">
                        <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="''" :label="false" fill />
                        <div class="absolute inset-0 bg-gradient-to-r from-canvas/95 via-canvas/85 to-canvas/60"></div>

                        <div class="relative p-4">
                            <div class="flex items-start gap-3">
                                <span class="grid size-14 shrink-0 place-items-center rounded-control bg-brand-600 text-white">
                                    <x-ui.topic-icon :topic="$build->topic" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        @if ($enrollment->isCompleted())
                                            <span class="badge badge-free">Completed</span>
                                        @else
                                            <span class="text-xs font-semibold text-brand-fg">In progress</span>
                                        @endif
                                        <span class="text-xs font-medium text-muted">{{ $completed }} of {{ $build->steps->count() }} Steps done</span>
                                    </div>

                                    <h3 class="mt-1 line-clamp-2 text-base font-semibold leading-snug">{{ $build->title }}</h3>

                                    <p class="mt-1 line-clamp-1 text-sm text-muted">
                                        @if ($nextStep)
                                            Next: {{ $nextStep->title }}
                                        @else
                                            All Steps done.
                                        @endif
                                    </p>

                                    <div class="mt-2 h-1.5 w-full overflow-hidden rounded-pill bg-fg/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                                        <span class="block h-full rounded-pill bg-brand-500" style="width: {{ $percent }}%"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                @if ($nextStep)
                                    @if ($loop->first)
                                        <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $nextStep->position]) }}" wire:navigate class="w-full md:w-full">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
                                            Continue
                                        </x-ui.button>
                                    @else
                                        <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $nextStep->position]) }}" wire:navigate variant="secondary" class="w-full md:w-full">
                                            Continue
                                        </x-ui.button>
                                    @endif
                                @else
                                    <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-full md:w-full">
                                        Review Build
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold">Pinned</h2>
                <p class="text-sm text-muted">The Builds you keep coming back to.</p>
            </div>
            @if ($this->pinned->isNotEmpty())
                <span class="chip">{{ $this->pinned->count() }} pinned</span>
            @endif
        </div>

        @if ($this->pinned->isEmpty())
            <div class="card mt-4 p-5">
                <p class="rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Open any Build and press <span class="font-medium text-fg">Pin</span> to keep it here with your progress.
                </p>
            </div>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($this->pinned as $build)
                    @php($next = $build->nextIncompleteStepFor(auth()->user()))
                    @php($done = count($build->completedStepIdsFor(auth()->user())))
                    @php($total = max(1, $build->steps->count()))
                    @php($percent = (int) round($done / $total * 100))

                    <article class="card p-4" wire:key="pinned-{{ $build->id }}">
                        <div class="flex items-start gap-3">
                            <span class="grid size-14 shrink-0 place-items-center rounded-control bg-brand-600 text-white">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path d="M9 3h6M10 3v5l-3 3v2h10v-2l-3-3V3M12 13v8" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>

                            <div class="min-w-0 flex-1">
                                <h3 class="line-clamp-2 text-sm font-semibold leading-snug">{{ $build->title }}</h3>
                                <p class="mt-0.5 truncate text-xs text-muted">{{ $build->topic?->name }}</p>
                            </div>

                            <span class="shrink-0 text-xs font-medium tabular-nums text-muted">{{ $done }} / {{ $build->steps->count() }}</span>
                        </div>

                        <div class="progress mt-3" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                            <span style="width: {{ $percent }}%"></span>
                        </div>

                        <div class="mt-3">
                            @if ($next)
                                <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $next->position]) }}" wire:navigate variant="secondary" class="w-full md:w-full">
                                    {{ $done > 0 ? 'Continue' : 'Start' }}
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-full md:w-full">
                                    Review
                                </x-ui.button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <x-ui.generated-content :items="$this->generated" />

    <section class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold">Your playlists</h2>
                <p class="text-sm text-muted">Group Builds your own way. Only you can see them.</p>
            </div>
            <span class="chip">{{ $this->playlists->count() }} {{ \Illuminate\Support\Str::plural('playlist', $this->playlists->count()) }}</span>
        </div>

        <form wire:submit="createPlaylist" class="card mt-4 space-y-3 p-4">
            <label for="playlistTitle" class="block">
                <span class="text-sm font-medium text-fg">New playlist title</span>
                <input
                    id="playlistTitle"
                    type="text"
                    wire:model="playlistTitle"
                    maxlength="80"
                    placeholder="e.g. Frontend Fundamentals"
                    class="field mt-1.5"
                >
            </label>

            @error('playlistTitle')
                <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror

            <x-ui.button type="submit" variant="secondary" class="w-full md:w-full">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="M8 6h13M8 12h13M8 18h9M3 6h.01M3 12h.01M3 18h.01M18 15v6M15 18h6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                Create playlist
            </x-ui.button>
        </form>

        @if ($this->playlists->isNotEmpty())
            <ul class="mt-3 divide-y divide-line overflow-hidden rounded-card border border-line bg-canvas">
                @foreach ($this->playlists as $playlist)
                    <li wire:key="personal-playlist-{{ $playlist->id }}">
                        <a href="{{ route('playlists.personal.show', $playlist) }}" wire:navigate class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="min-w-0 truncate text-sm font-semibold text-brand-fg">{{ $playlist->title }}</span>
                            <span class="flex shrink-0 items-center gap-2 text-xs text-muted">
                                {{ $playlist->items_count }} {{ \Illuminate\Support\Str::plural('Build', $playlist->items_count) }}
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-3 text-sm text-muted">No playlists yet. Create one above, or save a Build into a new one.</p>
        @endif
    </section>

    <section class="mt-8">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-xl font-bold">Showcases</h2>
                <p class="text-sm text-muted">Your proof of work, published from completed Builds.</p>
            </div>
            @if ($this->showcases->isNotEmpty())
                <x-ui.button href="{{ route('portfolio.show', auth()->user()->username) }}" wire:navigate variant="secondary" class="w-auto">
                    View Portfolio
                </x-ui.button>
            @endif
        </div>

        @if ($this->showcases->isEmpty())
            <div class="card mt-4 p-5 text-center">
                <span class="mx-auto grid size-10 place-items-center rounded-full bg-chip text-fg-soft">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2V17h6v-.3c0-.8.4-1.5 1-2A7 7 0 0 0 12 2Z" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <p class="mx-auto mt-3 max-w-sm text-sm text-muted">
                    Finish a Build to publish your first Showcase. The editor opens automatically when you complete every Step.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('portfolio.show', auth()->user()->username) }}" wire:navigate variant="secondary" class="w-full md:w-full">
                        View Portfolio
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($this->showcases as $showcase)
                    @php($build = $showcase->build)
                    @php($url = $showcase->isPublished() && $build
                        ? route('portfolio.showcase', ['user' => auth()->user()->username, 'showcase' => $showcase])
                        : ($build ? route('showcases.edit', $build) : null))
                    @if ($url)
                        <a href="{{ $url }}" wire:navigate wire:key="showcase-{{ $showcase->id }}" class="card flex items-center gap-3 p-4 transition hover:shadow-lift">
                            <div class="w-16 shrink-0">
                                <x-ui.cover :path="$build?->cover_path" :topic="$build?->topic" :alt="$showcase->title" :label="false" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1">
                                    <x-ui.badge :tone="$showcase->isPublished() ? 'free' : 'locked'">{{ $showcase->status->label() }}</x-ui.badge>
                                    @if ($showcase->visibility)
                                        <x-ui.badge :tone="$showcase->visibility->value === 'public' ? 'free' : 'locked'">{{ $showcase->visibility->label() }}</x-ui.badge>
                                    @endif
                                </div>
                                <p class="mt-1 truncate font-semibold">{{ $showcase->title }}</p>
                                <p class="truncate text-xs text-muted">{{ $build?->title }}</p>
                            </div>
                        </a>
                    @endif
                @endforeach
            </div>
        @endif
    </section>

    @if (auth()->user()->role === \App\Enums\Role::Learner)
        <section class="card mt-8 p-5 md:p-6">
            <h2 class="text-lg font-bold">Want to publish?</h2>
            <p class="mt-2 text-sm text-muted">
                Approved Mentors publish Builds, Courses, Playlists and Paths. Apply when you are ready.
            </p>
            <div class="mt-4">
                <x-ui.button href="{{ route('mentor.apply') }}" variant="secondary" class="w-full md:w-auto">
                    Apply to be a Mentor
                </x-ui.button>
            </div>
        </section>
    @endif
</div>
