<?php

use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\PersonalPlaylist;
use App\Support\Content\ContentLink;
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
            ->filter(fn ($enrollment): bool => $enrollment->enrollable instanceof Build)
            ->values();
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
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">{{ auth()->user()->role->label() }}</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">
                Hi, {{ auth()->user()->name }}.
            </h1>
            <p class="max-w-2xl text-muted">
                This is your learning home. Your Builds, progress and Showcases will appear here as you start them.
            </p>
        </div>

        <x-ui.avatar :user="auth()->user()" size="lg" />
    </div>

    <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 p-5">
        <div>
            <p class="font-bold">Your pass</p>
            <p class="mt-1 text-sm text-muted">Pick up where you left off. Your Showcases and Portfolio stay yours, always.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.pass-status :pass="$this->activePass" :show-empty="true" />
            <x-ui.button href="{{ route('pricing') }}" wire:navigate variant="secondary" class="w-auto">See passes</x-ui.button>
        </div>
    </div>

    <x-ui.generated-content :items="$this->generated" />

    <div class="mt-8 grid gap-4 md:grid-cols-2">
        <section class="card p-5 md:col-span-2 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold">Continue learning</h2>
                    <p class="text-sm text-muted">Pick up where you left off.</p>
                </div>
                @if ($this->enrollments->isNotEmpty())
                    <span class="chip">{{ $this->enrollments->count() }} recent</span>
                @endif
            </div>

            @if ($this->enrollments->isEmpty())
                <p class="mt-3 rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Nothing in progress yet. Your first Build is free — pick one and start.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('explore') }}" wire:navigate variant="secondary" class="w-full sm:w-auto">
                        Explore Builds
                    </x-ui.button>
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($this->enrollments as $enrollment)
                        @php($build = $enrollment->enrollable)
                        @php($nextStep = $build->nextIncompleteStepFor(auth()->user()))
                        @php($completed = count($build->completedStepIdsFor(auth()->user())))
                        <article class="flex flex-col gap-4 rounded-control border border-line bg-canvas p-4 sm:flex-row sm:items-center" wire:key="enrollment-{{ $enrollment->id }}">
                            <div class="w-24 shrink-0">
                                <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" :label="false" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate font-semibold">{{ $build->title }}</h3>
                                    @if ($enrollment->isCompleted())
                                        <x-ui.badge tone="free">Completed</x-ui.badge>
                                    @elseif ($nextStep)
                                        <x-ui.badge tone="locked">In progress</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="locked">In progress</x-ui.badge>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-muted">
                                    @if ($nextStep)
                                        Next: {{ $nextStep->title }}
                                    @else
                                        All Steps done.
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-muted tabular-nums">
                                    {{ $completed }} of {{ $build->steps->count() }} Steps done
                                </p>
                            </div>

                            <div class="shrink-0">
                                @if ($nextStep)
                                    <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $nextStep->position]) }}" wire:navigate variant="secondary" class="w-full sm:w-auto">
                                        Continue
                                    </x-ui.button>
                                @else
                                    <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-full sm:w-auto">
                                        Review Build
                                    </x-ui.button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card p-5 md:col-span-2 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold">Pinned</h2>
                    <p class="text-sm text-muted">The Builds you keep coming back to.</p>
                </div>
                @if ($this->pinned->isNotEmpty())
                    <span class="chip">{{ $this->pinned->count() }} pinned</span>
                @endif
            </div>

            @if ($this->pinned->isEmpty())
                <p class="mt-3 rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Open any Build and press <span class="font-medium text-fg">Pin</span> to keep it here with your progress.
                </p>
            @else
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($this->pinned as $build)
                        @php($next = $build->nextIncompleteStepFor(auth()->user()))
                        @php($done = count($build->completedStepIdsFor(auth()->user())))
                        @php($total = max(1, $build->steps->count()))

                        <article class="rounded-control border border-line bg-canvas p-4" wire:key="pinned-{{ $build->id }}">
                            <div class="flex items-start gap-3">
                                <div class="w-16 shrink-0">
                                    <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" :label="false" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="truncate font-semibold">{{ $build->title }}</h3>
                                    <p class="truncate text-xs text-muted">{{ $build->topic?->name }}</p>
                                </div>
                            </div>

                            <div class="mt-3 flex items-center gap-3">
                                <div class="progress flex-1" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($done / $total * 100) }}">
                                    <span style="width: {{ round($done / $total * 100) }}%"></span>
                                </div>
                                <span class="shrink-0 text-xs text-muted tabular-nums">{{ $done }} / {{ $build->steps->count() }}</span>
                            </div>

                            <div class="mt-3">
                                @if ($next)
                                    <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $next->position]) }}" wire:navigate variant="secondary" class="w-full">
                                        {{ $done > 0 ? 'Continue' : 'Start' }}
                                    </x-ui.button>
                                @else
                                    <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-full">
                                        Review
                                    </x-ui.button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card p-5 md:col-span-2 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold">Your playlists</h2>
                    <p class="text-sm text-muted">Group Builds your own way. Only you can see them.</p>
                </div>
                <span class="chip">{{ $this->playlists->count() }} {{ \Illuminate\Support\Str::plural('playlist', $this->playlists->count()) }}</span>
            </div>

            <form wire:submit="createPlaylist" class="mt-4 flex flex-col gap-2 sm:flex-row">
                <label for="playlistTitle" class="sr-only">New playlist title</label>
                <input id="playlistTitle" type="text" wire:model="playlistTitle" maxlength="80" placeholder="New playlist title" class="field flex-1">
                <x-ui.button type="submit" variant="secondary" class="w-full sm:w-auto">Create playlist</x-ui.button>
            </form>

            @error('playlistTitle')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror

            @if ($this->playlists->isEmpty())
                <p class="mt-4 text-sm text-muted">No playlists yet. Create one above, or save a Build into a new one.</p>
            @else
                <ul class="mt-4 divide-y divide-line">
                    @foreach ($this->playlists as $playlist)
                        <li class="flex items-center justify-between gap-3 py-2" wire:key="personal-playlist-{{ $playlist->id }}">
                            <a href="{{ route('playlists.personal.show', $playlist) }}" wire:navigate class="min-w-0 truncate font-medium text-brand-fg hover:underline">
                                {{ $playlist->title }}
                            </a>
                            <span class="shrink-0 text-xs text-muted tabular-nums">
                                {{ $playlist->items_count }} {{ \Illuminate\Support\Str::plural('Build', $playlist->items_count) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card p-5 md:col-span-2 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold">Showcases</h2>
                    <p class="text-sm text-muted">Your proof of work, published from completed Builds.</p>
                </div>
                <x-ui.button href="{{ route('portfolio.show', auth()->user()->username) }}" wire:navigate variant="secondary" class="w-auto">
                    View Portfolio
                </x-ui.button>
            </div>

            @if ($this->showcases->isEmpty())
                <p class="mt-3 rounded-control bg-chip px-4 py-3 text-sm text-muted">
                    Finish a Build to publish your first Showcase. The editor opens automatically when you complete every Step.
                </p>
            @else
                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->showcases as $showcase)
                        @php($build = $showcase->build)
                        @php($url = $showcase->isPublished() && $build
                            ? route('portfolio.showcase', ['user' => auth()->user()->username, 'showcase' => $showcase])
                            : ($build ? route('showcases.edit', $build) : null))
                        @if ($url)
                            <a href="{{ $url }}" wire:navigate wire:key="showcase-{{ $showcase->id }}" class="flex items-center gap-3 rounded-control border border-line bg-canvas p-4 transition hover:shadow-lift">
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
            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">Want to publish?</h2>
                <p class="mt-2 text-sm text-muted">
                    Approved Mentors publish Builds, Courses, Playlists and Paths. Apply when you are ready.
                </p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('mentor.apply') }}" variant="secondary" class="sm:w-auto">
                        Apply to be a Mentor
                    </x-ui.button>
                </div>
            </section>
        @endif

    </div>
</div>
