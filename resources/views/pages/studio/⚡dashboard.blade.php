<?php

use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\PublisherGuideAcknowledgement;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public ?PublisherGuideAcknowledgement $guideAcknowledgement = null;

    public function mount(): void
    {
        Gate::authorize('access-studio');

        $this->guideAcknowledgement = auth()->user()->publisherGuideAcknowledgement()->first();
    }

    #[Computed]
    public function builds()
    {
        $user = auth()->user();

        return Build::query()
            ->with('topic')
            ->withCount('steps')
            ->when(! $user->isSuperadmin(), fn ($query) => $query->where('owner_id', $user->id))
            ->latest()
            ->get();
    }

    #[Computed]
    public function courses()
    {
        $user = auth()->user();

        return Course::query()
            ->with('topic')
            ->withCount('items')
            ->when(! $user->isSuperadmin(), fn ($query) => $query->where('owner_id', $user->id))
            ->latest()
            ->get();
    }
    #[Computed]
    public function paths()
    {
        $user = auth()->user();

        return Path::query()
            ->with('topic')
            ->withCount('phases')
            ->when(! $user->isSuperadmin(), fn ($query) => $query->where('owner_id', $user->id))
            ->latest()
            ->get();
    }

    #[Computed]
    public function playlists()
    {
        $user = auth()->user();

        return Playlist::query()
            ->with('topic')
            ->withCount('items')
            ->when(! $user->isSuperadmin(), fn ($query) => $query->where('owner_id', $user->id))
            ->latest()
            ->get();
    }
};?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="chip">Studio</span>
                @if ($guideAcknowledgement?->status === \App\Enums\PublisherGuideResponse::Agreed)
                    <x-ui.badge tone="free">Publisher guide agreed</x-ui.badge>
                @elseif ($guideAcknowledgement?->status === \App\Enums\PublisherGuideResponse::Declined)
                    <x-ui.badge tone="locked">Publisher guide declined</x-ui.badge>
                @endif
            </div>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Your content</h1>
            <p class="max-w-2xl text-muted">
                Builds are hands-on projects made of Steps. Courses order Builds, Paths guide a learner end to end, and Playlists collect content.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-row">
            <x-ui.button href="{{ route('studio.builds.create') }}" wire:navigate class="sm:w-auto">
                New Build
            </x-ui.button>
            <x-ui.button href="{{ route('studio.courses.create') }}" wire:navigate variant="secondary" class="sm:w-auto">
                New Course
            </x-ui.button>
            <x-ui.button href="{{ route('studio.paths.create') }}" wire:navigate variant="secondary" class="sm:w-auto">
                New Path
            </x-ui.button>
            <x-ui.button href="{{ route('studio.playlists.create') }}" wire:navigate variant="secondary" class="sm:w-auto">
                New Playlist
            </x-ui.button>
            <x-ui.button href="{{ route('studio.guide') }}" wire:navigate variant="secondary" class="sm:w-auto">
                Publisher guide
            </x-ui.button>
            <x-ui.button href="{{ route('studio.wallet') }}" wire:navigate variant="secondary" class="sm:w-auto">
                Wallet
            </x-ui.button>
        </div>
    </div>

    @if (! $guideAcknowledgement)
        <section class="card mt-8 border border-brand-100 p-5 md:p-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="max-w-2xl space-y-1">
                    <span class="chip">Start here</span>
                    <h2 class="text-xl font-bold">Read the Publisher guide</h2>
                    <p class="text-sm text-muted">
                        Understand Builds, Steps, Courses, Playlists and Paths, how to write a Course, and how Beth can help you.
                        Agree or decline once; you can reopen it anytime.
                    </p>
                </div>
                <x-ui.button href="{{ route('studio.guide') }}" wire:navigate class="w-full md:w-auto">
                    Open the guide
                </x-ui.button>
            </div>
        </section>
    @elseif ($guideAcknowledgement->status === \App\Enums\PublisherGuideResponse::Declined)
        <x-ui.alert tone="warning" class="mt-6">
            You declined the Publisher guide. Studio is still open.
            <a href="{{ route('studio.guide') }}" wire:navigate class="font-semibold underline underline-offset-2">Read it again</a>.
        </x-ui.alert>
    @endif

    <section class="mt-10">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold">Builds</h2>
                <p class="text-sm text-muted">{{ $this->builds->count() }} in your workspace</p>
            </div>
        </div>

        @if ($this->builds->isEmpty())
            <div class="card mt-4 p-8 text-center">
                <h3 class="text-lg font-bold">No Builds yet</h3>
                <p class="mt-1 text-sm text-muted">Create a Build, add Steps, then publish when the checklist passes.</p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('studio.builds.create') }}" wire:navigate class="mx-auto md:w-auto">
                        Create your first Build
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->builds as $build)
                    <article class="card overflow-hidden" wire:key="studio-build-{{ $build->id }}">
                        <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" class="rounded-none" />

                        <div class="space-y-3 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.status-badge :status="$build->status" />
                                <x-ui.access-badge :item="$build" />
                                @if ($build->ai_assisted)
                                    <x-ui.badge tone="ai">AI-assisted</x-ui.badge>
                                @endif
                            </div>

                            <div>
                                <h3 class="line-clamp-2 font-bold">{{ $build->title }}</h3>
                                <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $build->summary }}</p>
                            </div>

                            <p class="text-xs text-muted">
                                {{ $build->steps_count }} {{ \Illuminate\Support\Str::plural('Step', $build->steps_count) }}
                                · {{ $build->topic?->name }}
                                · {{ $build->level->label() }}
                            </p>

                            <div class="flex items-center gap-2">
                                <x-ui.button href="{{ route('studio.builds.edit', $build) }}" wire:navigate variant="secondary" class="w-auto">
                                    Edit
                                </x-ui.button>
                                <a href="{{ route('studio.builds.preview', $build) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                                    Preview
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-12">
        <div>
            <h2 class="text-xl font-bold">Courses</h2>
            <p class="text-sm text-muted">{{ $this->courses->count() }} in your workspace</p>
        </div>

        @if ($this->courses->isEmpty())
            <div class="card mt-4 p-8 text-center">
                <h3 class="text-lg font-bold">No Courses yet</h3>
                <p class="mt-1 text-sm text-muted">A Course orders Builds into a guided sequence.</p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('studio.courses.create') }}" wire:navigate class="mx-auto md:w-auto">
                        Create your first Course
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->courses as $course)
                    <article class="card overflow-hidden" wire:key="studio-course-{{ $course->id }}">
                        <x-ui.cover :path="$course->cover_path" :topic="$course->topic" :alt="$course->title" class="rounded-none" />

                        <div class="space-y-3 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.status-badge :status="$course->status" />
                                <x-ui.access-badge :item="$course" />
                            </div>

                            <div>
                                <h3 class="line-clamp-2 font-bold">{{ $course->title }}</h3>
                                <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $course->summary }}</p>
                            </div>

                            <p class="text-xs text-muted">
                                {{ $course->items_count }} {{ \Illuminate\Support\Str::plural('Build', $course->items_count) }}
                                · {{ $course->topic?->name }}
                                · {{ $course->level->label() }}
                            </p>

                            <div class="flex items-center gap-2">
                                <x-ui.button href="{{ route('studio.courses.edit', $course) }}" wire:navigate variant="secondary" class="w-auto">
                                    Edit
                                </x-ui.button>
                                @if ($course->isPublished())
                                    <a href="{{ route('courses.show', $course) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                                        View
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-12">
        <div>
            <h2 class="text-xl font-bold">Paths</h2>
            <p class="text-sm text-muted">{{ $this->paths->count() }} in your workspace</p>
        </div>

        @if ($this->paths->isEmpty())
            <div class="card mt-4 p-8 text-center">
                <h3 class="text-lg font-bold">No Paths yet</h3>
                <p class="mt-1 text-sm text-muted">A Path guides a learner through phases of Builds, Courses and Playlists.</p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('studio.paths.create') }}" wire:navigate class="mx-auto md:w-auto">
                        Create your first Path
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->paths as $path)
                    <article class="card overflow-hidden" wire:key="studio-path-{{ $path->id }}">
                        <x-ui.cover :path="$path->cover_path" :topic="$path->topic" :alt="$path->title" class="rounded-none" />

                        <div class="space-y-3 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.status-badge :status="$path->status" />
                                <x-ui.access-badge :item="$path" />
                            </div>

                            <div>
                                <h3 class="line-clamp-2 font-bold">{{ $path->title }}</h3>
                                <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $path->summary }}</p>
                            </div>

                            <p class="text-xs text-muted">
                                {{ $path->phases_count }} {{ \Illuminate\Support\Str::plural('phase', $path->phases_count) }}
                                · {{ $path->topic?->name }}
                                · {{ $path->level->label() }}
                            </p>

                            <div class="flex items-center gap-2">
                                <x-ui.button href="{{ route('studio.paths.edit', $path) }}" wire:navigate variant="secondary" class="w-auto">
                                    Edit
                                </x-ui.button>
                                @if ($path->isPublished())
                                    <a href="{{ route('paths.show', $path) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                                        View
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-12">
        <div>
            <h2 class="text-xl font-bold">Playlists</h2>
            <p class="text-sm text-muted">{{ $this->playlists->count() }} in your workspace</p>
        </div>

        @if ($this->playlists->isEmpty())
            <div class="card mt-4 p-8 text-center">
                <h3 class="text-lg font-bold">No Playlists yet</h3>
                <p class="mt-1 text-sm text-muted">A Playlist collects published Builds and Courses around a theme.</p>
                <div class="mt-4">
                    <x-ui.button href="{{ route('studio.playlists.create') }}" wire:navigate class="mx-auto md:w-auto">
                        Create your first Playlist
                    </x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->playlists as $playlist)
                    <article class="card overflow-hidden" wire:key="studio-playlist-{{ $playlist->id }}">
                        <x-ui.cover :path="$playlist->cover_path" :topic="$playlist->topic" :alt="$playlist->title" class="rounded-none" />

                        <div class="space-y-3 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.status-badge :status="$playlist->status" />
                                <x-ui.access-badge :item="$playlist" />
                            </div>

                            <div>
                                <h3 class="line-clamp-2 font-bold">{{ $playlist->title }}</h3>
                                <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $playlist->summary }}</p>
                            </div>

                            <p class="text-xs text-muted">
                                {{ $playlist->items_count }} {{ \Illuminate\Support\Str::plural('item', $playlist->items_count) }}
                                · {{ $playlist->topic?->name }}
                            </p>

                            <div class="flex items-center gap-2">
                                <x-ui.button href="{{ route('studio.playlists.edit', $playlist) }}" wire:navigate variant="secondary" class="w-auto">
                                    Edit
                                </x-ui.button>
                                @if ($playlist->isPublished())
                                    <a href="{{ route('playlists.show', $playlist) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                                        View
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
