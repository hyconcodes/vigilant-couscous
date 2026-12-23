<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Actions\Community\CreateThread;
use App\Models\Space;
use App\Models\Thread;
use App\Support\Seo\PageMeta;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Space $space;

    public string $title = '';

    public string $body = '';

    public function mount(Space $space): void
    {
        abort_unless($space->is_active, 404);

        $this->space = $space->load(['topic', 'creator']);

        PageMeta::share(
            $space->name.': Praxcamp',
            $space->description ?: 'Join the '.$space->name.' discussion space on Praxcamp.',
        );
    }

    #[Computed]
    public function threads()
    {
        return Thread::query()
            ->published()
            ->where('space_id', $this->space->id)
            ->with('user')
            ->withCount(['posts' => fn ($query) => $query->published()])
            ->orderByDesc('is_pinned')
            ->latest('last_activity_at')
            ->get();
    }

    public function createThread(CreateThread $create): void
    {
        Gate::authorize('create', Thread::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'min:6', 'max:180'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $key = 'thread:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('body', 'You are starting threads too quickly. Try again in a few minutes.');

            return;
        }

        RateLimiter::hit($key, 600);
        $thread = $create->handle(auth()->user(), $this->space, $validated['title'], $validated['body']);

        $this->redirect(route('community.thread', ['space' => $this->space, 'thread' => $thread]), navigate: true);
    }

    public function deleteThread(int $threadId, RecordAuditEntry $audit): void
    {
        $thread = Thread::query()
            ->where('space_id', $this->space->id)
            ->findOrFail($threadId);

        Gate::authorize('delete', $thread);

        $audit->handle(auth()->user(), 'thread.deleted', $thread, [
            'title' => $thread->title,
            'space' => $this->space->name,
        ]);

        $thread->delete();

        unset($this->threads);
        $this->dispatch('toast', type: 'success', message: 'Thread deleted.');
    }

    public function deleteSpace(RecordAuditEntry $audit): void
    {
        Gate::authorize('delete', $this->space);

        $audit->handle(auth()->user(), 'space.deleted', $this->space, [
            'name' => $this->space->name,
            'slug' => $this->space->slug,
        ]);

        $this->space->delete();

        $this->redirect(route('community.index'), navigate: true);
    }
};
?>

<div class="mx-auto max-w-[1000px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('community.index') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Community</a>
        <span class="text-subtle">/</span>
        <span class="chip">{{ $space->topic?->name ?? 'Space' }}</span>
    </div>

    <div class="mt-3 max-w-3xl space-y-2">
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">{{ $space->name }}</h1>
        @if ($space->description)
            <p class="text-muted">{{ $space->description }}</p>
        @endif
        <p class="text-sm text-muted">{{ $this->threads->count() }} {{ \Illuminate\Support\Str::plural('thread', $this->threads->count()) }}</p>
        @can('delete', $space)
            <button
                type="button"
                wire:click="deleteSpace"
                wire:confirm="Delete this space and every thread inside it?"
                class="text-sm font-medium text-danger-ink hover:underline"
            >
                Delete space
            </button>
        @endcan
    </div>

    @auth
        <details class="card mt-8 p-5 md:p-6">
            <summary class="cursor-pointer font-bold">Start a thread</summary>
            <form wire:submit="createThread" class="mt-4 space-y-4">
                <x-ui.field name="title" label="Title" wire:model="title" required help="Ask a clear question or name the discussion." />
                <x-ui.textarea name="body" label="What is on your mind?" wire:model="body" rows="4" required />
                @error('body') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="createThread" class="w-auto">
                    Post thread
                </x-ui.button>
            </form>
        </details>
    @else
        <div class="card mt-8 flex flex-wrap items-center justify-between gap-3 p-5">
            <p class="text-sm text-muted">Log in to start a thread or reply.</p>
            <x-ui.button href="{{ route('login') }}" wire:navigate class="w-auto">Log in</x-ui.button>
        </div>
    @endauth

    <section class="mt-8">
        @if ($this->threads->isEmpty())
            <div class="card p-8 text-center">
                <h2 class="text-lg font-bold">No threads yet</h2>
                <p class="mt-1 text-sm text-muted">Be the first to ask something in this space.</p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($this->threads as $thread)
                    <article class="card p-4 md:p-5" wire:key="thread-{{ $thread->id }}">
                        <div class="flex items-start gap-3">
                            <x-ui.avatar :user="$thread->user" size="md" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($thread->is_pinned)
                                        <x-ui.badge tone="paid">Pinned</x-ui.badge>
                                    @endif
                                    <a href="{{ route('community.thread', ['space' => $space, 'thread' => $thread]) }}" wire:navigate class="font-bold hover:underline">
                                        {{ $thread->title }}
                                    </a>
                                </div>
                                <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $thread->body }}</p>
                                <p class="mt-2 text-xs text-muted">
                                    {{ $thread->user->name }} · {{ $thread->posts_count }} {{ \Illuminate\Support\Str::plural('reply', $thread->posts_count) }}
                                    · {{ $thread->last_activity_at?->diffForHumans() ?? $thread->created_at?->diffForHumans() }}
                                </p>
                            </div>
                            @can('delete', $thread)
                                <button
                                    type="button"
                                    wire:click="deleteThread({{ $thread->id }})"
                                    wire:confirm="Delete this thread and all its replies?"
                                    class="shrink-0 text-xs font-medium text-danger-ink hover:underline"
                                >
                                    Delete
                                </button>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
