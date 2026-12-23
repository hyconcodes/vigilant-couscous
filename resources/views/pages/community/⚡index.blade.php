<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Space;
use App\Models\Thread;
use App\Support\Community\CommunityFeed;
use App\Support\Seo\PageMeta;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        PageMeta::share(
            'Community: Praxcamp',
            'Ask questions, share progress and talk through problems with other Praxcamp learners.',
        );
    }

    #[Computed]
    public function feed()
    {
        return app(CommunityFeed::class)->for(auth()->user());
    }

    #[Computed]
    public function spaces()
    {
        return Space::query()
            ->active()
            ->with('topic')
            ->withCount(['threads' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function recentThreads()
    {
        return Thread::query()
            ->published()
            ->with(['space', 'user'])
            ->withCount(['posts' => fn ($query) => $query->published()])
            ->latest('last_activity_at')
            ->limit(5)
            ->get();
    }

    public function deleteSpace(int $spaceId, RecordAuditEntry $audit): void
    {
        $space = Space::query()->findOrFail($spaceId);

        Gate::authorize('delete', $space);

        $audit->handle(auth()->user(), 'space.deleted', $space, [
            'name' => $space->name,
            'slug' => $space->slug,
        ]);

        $space->delete();

        unset($this->spaces, $this->recentThreads, $this->feed);
        $this->dispatch('toast', type: 'success', message: 'Space deleted.');
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="max-w-3xl space-y-2">
        <span class="chip">Community</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Learn in public</h1>
        <p class="text-muted">
            Follow learners, see what they finish, and talk through problems in topic spaces.
            You do not need to post everything you build.
        </p>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.45fr_1fr] lg:items-start">
        <section>
            <div class="flex items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold">Activity</h2>
                    <p class="text-sm text-muted">
                        @auth
                            People you follow, plus your own wins.
                        @else
                            Recent public wins from the community.
                        @endauth
                    </p>
                </div>
            </div>

            @if ($this->feed->isEmpty())
                <div class="card mt-4 p-8 text-center">
                    <h3 class="text-lg font-bold">No activity yet</h3>
                    <p class="mt-1 text-sm text-muted">
                        Follow a few learners, or finish a Build to start the feed.
                    </p>
                    @guest
                        <div class="mt-4">
                            <x-ui.button href="{{ route('register') }}" class="mx-auto md:w-auto">Join the community</x-ui.button>
                        </div>
                    @endguest
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($this->feed as $activity)
                        @php($subject = $activity->subject)
                        <article class="card flex gap-3 p-4" wire:key="activity-{{ $activity->id }}">
                            <x-ui.avatar :user="$activity->user" size="md" />

                            <div class="min-w-0 flex-1">
                                <p class="text-sm">
                                    <a href="{{ route('portfolio.show', $activity->user->username) }}" wire:navigate class="font-semibold hover:underline">
                                        {{ $activity->user->name }}
                                    </a>
                                    {{ $activity->type === \App\Enums\ActivityType::BuildCompleted ? 'finished the Build' : 'published' }}
                                    @if ($subject instanceof \App\Models\Build && $subject->isVisibleTo(auth()->user()))
                                        <a href="{{ route('builds.show', $subject) }}" wire:navigate class="font-semibold text-brand-fg hover:underline">{{ $subject->title }}</a>
                                    @elseif ($subject instanceof \App\Models\Showcase)
                                        <a href="{{ route('portfolio.showcase', ['user' => $activity->user->username, 'showcase' => $subject]) }}" wire:navigate class="font-semibold text-brand-fg hover:underline">{{ $subject->title }}</a>
                                    @endif
                                </p>
                                <p class="mt-1 text-xs text-muted">{{ $activity->created_at?->diffForHumans() }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <aside class="space-y-6">
            <section class="card p-5">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Spaces</h2>
                        <p class="text-sm text-muted">Talk by topic.</p>
                    </div>
                    @can('create', \App\Models\Space::class)
                        <a href="{{ route('admin.spaces.index') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Manage</a>
                    @endcan
                </div>

                @if ($this->spaces->isEmpty())
                    <p class="mt-4 rounded-control bg-chip px-4 py-3 text-sm text-muted">No spaces yet.</p>
                @else
                    <div class="mt-4 space-y-2">
                        @foreach ($this->spaces as $space)
                            <div class="flex items-center gap-2" wire:key="space-{{ $space->id }}">
                                <a href="{{ route('community.space', $space) }}" wire:navigate class="flex min-w-0 flex-1 items-center justify-between gap-3 rounded-control border border-line bg-canvas px-4 py-3 transition hover:shadow-lift">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold">{{ $space->name }}</p>
                                        <p class="truncate text-xs text-muted">{{ $space->topic?->name ?? 'General' }}</p>
                                    </div>
                                    <span class="chip">{{ $space->threads_count }}</span>
                                </a>
                                @can('delete', $space)
                                    <button
                                        type="button"
                                        wire:click="deleteSpace({{ $space->id }})"
                                        wire:confirm="Delete this space and every thread inside it?"
                                        class="shrink-0 text-xs font-medium text-danger-ink hover:underline"
                                    >
                                        Delete
                                    </button>
                                @endcan
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Latest threads</h2>

                @if ($this->recentThreads->isEmpty())
                    <p class="mt-3 text-sm text-muted">No discussions yet.</p>
                @else
                    <div class="mt-3 space-y-3">
                        @foreach ($this->recentThreads as $thread)
                            <a href="{{ route('community.thread', ['space' => $thread->space, 'thread' => $thread]) }}" wire:navigate wire:key="thread-{{ $thread->id }}" class="block">
                                <p class="line-clamp-2 text-sm font-semibold hover:underline">{{ $thread->title }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $thread->space->name }} · {{ $thread->posts_count }} {{ \Illuminate\Support\Str::plural('reply', $thread->posts_count) }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        </aside>
    </div>
</div>
