<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Actions\Community\PostThreadReply;
use App\Enums\PostStatus;
use App\Models\Space;
use App\Models\Thread;
use App\Models\ThreadPost;
use App\Support\Content\MarkdownRenderer;
use App\Support\Seo\PageMeta;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Space $space;

    public Thread $thread;

    public string $body = '';

    public function mount(Space $space, Thread $thread): void
    {
        abort_unless($space->is_active, 404);
        abort_unless($thread->space_id === $space->id, 404);

        $isOwner = auth()->check() && (auth()->id() === $thread->user_id || auth()->user()->isSuperadmin());
        abort_unless($thread->status === PostStatus::Published || $isOwner, 404);

        $this->space = $space->load('topic');
        $this->thread = $thread->load('user');

        PageMeta::share(
            $thread->title.': Praxcamp',
            Str::limit(strip_tags($thread->body), 155) ?: 'A discussion in '.$space->name.' on Praxcamp.',
            $thread->status === PostStatus::Published ? 'index, follow' : 'noindex, nofollow',
        );
    }

    #[Computed]
    public function posts()
    {
        return ThreadPost::query()
            ->published()
            ->where('thread_id', $this->thread->id)
            ->with('user')
            ->oldest()
            ->get();
    }

    public function reply(PostThreadReply $postReply): void
    {
        Gate::authorize('create', ThreadPost::class);

        $validated = $this->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $key = 'thread-reply:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('body', 'You are replying too quickly. Try again in a minute.');

            return;
        }

        RateLimiter::hit($key, 60);

        $postReply->handle(auth()->user(), $this->thread, $validated['body']);
        $this->body = '';
        $this->thread = $this->thread->refresh();
        unset($this->posts);
        $this->dispatch('toast', type: 'success', message: 'Reply posted.');
    }

    public function deleteThread(RecordAuditEntry $audit): void
    {
        Gate::authorize('delete', $this->thread);

        $space = $this->space;

        $audit->handle(auth()->user(), 'thread.deleted', $this->thread, [
            'title' => $this->thread->title,
            'space' => $space->name,
        ]);

        $this->thread->delete();

        $this->redirect(route('community.space', $space), navigate: true);
    }

    public function deletePost(int $postId, RecordAuditEntry $audit): void
    {
        $post = ThreadPost::query()
            ->where('thread_id', $this->thread->id)
            ->findOrFail($postId);

        Gate::authorize('delete', $post);

        $audit->handle(auth()->user(), 'thread_post.deleted', $post, [
            'thread_id' => $this->thread->id,
            'title' => $this->thread->title,
        ]);

        $post->delete();

        unset($this->posts);
        $this->thread = $this->thread->refresh();
        $this->dispatch('toast', type: 'success', message: 'Reply deleted.');
    }
};
?>

<div class="mx-auto max-w-[900px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('community.index') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Community</a>
        <span class="text-subtle">/</span>
        <a href="{{ route('community.space', $space) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">{{ $space->name }}</a>
        <span class="text-subtle">/</span>
        <span class="chip">Thread</span>
    </div>

    @if ($thread->status === PostStatus::Hidden)
        <x-ui.alert tone="warning" class="mt-4">This thread is hidden from the community. Only you and the moderators can see it.</x-ui.alert>
    @endif

    <article class="card mt-5 p-5 md:p-6">
        <h1 class="text-[26px] font-bold leading-[1.2] tracking-[-0.01em]">{{ $thread->title }}</h1>
        <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-muted">
            <span class="flex items-center gap-2">
                <x-ui.avatar :user="$thread->user" size="sm" />
                {{ $thread->user->name }}
            </span>
            <span aria-hidden="true">·</span>
            <span>{{ $thread->created_at?->diffForHumans() }}</span>
            @auth
                @if (auth()->id() !== $thread->user_id)
                    <livewire:report-button :reportable="$thread" :key="'report-thread-'.$thread->id" />
                @endif
            @endauth
            @can('delete', $thread)
                <button
                    type="button"
                    wire:click="deleteThread"
                    wire:confirm="Delete this thread and all its replies?"
                    class="text-sm font-medium text-danger-ink hover:underline"
                >
                    Delete thread
                </button>
            @endcan
        </div>
        <div class="lesson mt-4 text-sm">
            {!! MarkdownRenderer::toHtml($thread->body) !!}
        </div>
    </article>

    <section class="mt-6">
        <h2 class="text-lg font-bold">{{ $this->posts->count() }} {{ \Illuminate\Support\Str::plural('reply', $this->posts->count()) }}</h2>

        @if ($this->posts->isEmpty())
            <div class="card mt-3 p-6 text-sm text-muted">No replies yet. Add the first one.</div>
        @else
            <div class="mt-3 space-y-3">
                @foreach ($this->posts as $post)
                    <article class="card p-4" wire:key="post-{{ $post->id }}">
                        <div class="flex items-start gap-3">
                            <x-ui.avatar :user="$post->user" size="md" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-sm">
                                    <span class="font-semibold">{{ $post->user->name }}</span>
                                    <span class="text-xs text-muted">{{ $post->created_at?->diffForHumans() }}</span>
                                    @auth
                                        @if (auth()->id() !== $post->user_id)
                                            <livewire:report-button :reportable="$post" :key="'report-post-'.$post->id" />
                                        @endif
                                    @endauth
                                    @can('delete', $post)
                                        <button
                                            type="button"
                                            wire:click="deletePost({{ $post->id }})"
                                            wire:confirm="Delete this reply?"
                                            class="text-xs font-medium text-danger-ink hover:underline"
                                        >
                                            Delete
                                        </button>
                                    @endcan
                                </div>
                                <div class="lesson mt-2 text-sm">
                                    {!! MarkdownRenderer::toHtml($post->body) !!}
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    @auth
        <form wire:submit="reply" class="card mt-6 space-y-3 p-5">
            <x-ui.textarea name="body" label="Reply" wire:model="body" rows="3" required />
            @error('body') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="reply" class="w-auto">Post reply</x-ui.button>
        </form>
    @else
        <div class="card mt-6 flex flex-wrap items-center justify-between gap-3 p-5">
            <p class="text-sm text-muted">Log in to reply to this thread.</p>
            <x-ui.button href="{{ route('login') }}" wire:navigate class="w-auto">Log in</x-ui.button>
        </div>
    @endauth
</div>
