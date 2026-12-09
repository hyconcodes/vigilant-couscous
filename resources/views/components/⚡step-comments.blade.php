<?php

use App\Actions\Community\MarkCommentAsAnswer;
use App\Actions\Community\PostStepComment;
use App\Models\Comment;
use App\Models\Step;
use App\Support\Notifications\PushNotifier;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Step $step;

    public string $body = '';

    public bool $isQuestion = false;

    public ?int $replyToId = null;

    public string $replyToName = '';

    public function mount(Step $step): void
    {
        $this->step = $step->load('build');

        abort_unless(
            $this->step->build->accessibleStepsFor(auth()->user())->contains('id', $this->step->id),
            403,
        );
    }

    #[Computed]
    public function comments()
    {
        return Comment::query()
            ->published()
            ->where('commentable_type', $this->step->getMorphClass())
            ->where('commentable_id', $this->step->id)
            ->whereNull('parent_id')
            ->with(['user', 'replies.user'])
            ->latest()
            ->get();
    }

    public function post(PushNotifier $push): void
    {        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        Gate::authorize('create', Comment::class);

        $validated = $this->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $key = 'step-comment:'.auth()->id();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('body', 'You are commenting too quickly. Try again in a minute.');

            return;
        }

        $parent = null;

        if ($this->replyToId) {
            $parent = Comment::query()
                ->published()
                ->where('commentable_type', $this->step->getMorphClass())
                ->where('commentable_id', $this->step->id)
                ->whereNull('parent_id')
                ->find($this->replyToId);

            if (! $parent) {
                $this->addError('body', 'That comment is no longer available.');

                return;
            }
        }

        RateLimiter::hit($key, 60);

        app(PostStepComment::class)->handle(
            auth()->user(),
            $this->step,
            $validated['body'],
            $this->isQuestion,
            $parent,
        );

        if ($parent && $parent->user_id !== auth()->id()) {
            $push->send(
                $parent->user,
                'comment_reply',
                'New reply on your comment',
                'Someone replied in a Step you follow.',
                route('learn.show', ['build' => $this->step->build, 'step' => $this->step->position]),
            );
        }

        $this->reset('body', 'isQuestion', 'replyToId', 'replyToName');
        $this->dispatch('toast', type: 'success', message: $parent ? 'Reply posted.' : 'Comment posted.');
        unset($this->comments);
    }

    public function reply(int $commentId): void
    {
        $comment = Comment::query()
            ->published()
            ->where('commentable_type', $this->step->getMorphClass())
            ->where('commentable_id', $this->step->id)
            ->whereNull('parent_id')
            ->with('user')
            ->find($commentId);

        if (! $comment) {
            return;
        }

        $this->replyToId = $comment->id;
        $this->replyToName = $comment->user->name;
        $this->isQuestion = false;
        $this->resetErrorBag('body');
    }

    public function cancelReply(): void
    {
        $this->reset('replyToId', 'replyToName');
    }

    public function markAnswer(int $commentId, PushNotifier $push): void
    {
        $comment = Comment::query()->with(['commentable', 'parent'])->findOrFail($commentId);

        Gate::authorize('markAnswer', $comment);

        app(MarkCommentAsAnswer::class)->handle($comment);

        if ($comment->parent && $comment->parent->user_id !== auth()->id()) {
            $push->send(
                $comment->parent->user,
                'question_answer',
                'Your question has an answer',
                'Someone answered a question in a Step you follow.',
                route('learn.show', ['build' => $this->step->build, 'step' => $this->step->position]),
            );
        }

        $this->dispatch('toast', type: 'success', message: 'Answer marked.');
        unset($this->comments);
    }
};
?>

<section class="card p-5" aria-labelledby="step-comments-title">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="step-comments-title" class="text-lg font-bold">Questions &amp; comments</h2>
            <p class="text-sm text-muted">Ask about this Step, or help someone else.</p>
        </div>
        @if (auth()->check())
            <span class="chip">5 per minute</span>
        @endif
    </div>

    @auth
        <form wire:submit="post" class="mt-4 space-y-3">
            @if ($replyToId)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-control bg-chip px-3 py-2 text-sm">
                    <span class="text-muted">Replying to <span class="font-medium text-fg">{{ $replyToName }}</span></span>
                    <button type="button" wire:click="cancelReply" class="font-medium text-brand-fg hover:underline">Cancel</button>
                </div>
            @endif

            <textarea
                rows="3"
                wire:model="body"
                class="field field-area @error('body') field-error @enderror"
                placeholder="{{ $replyToId ? 'Write your reply…' : 'Ask a question or leave a comment…' }}"
                aria-label="Comment"
            ></textarea>

            @error('body')
                <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror

            <div class="flex flex-wrap items-center justify-between gap-3">
                @if (! $replyToId)
                    <label class="inline-flex items-center gap-2 text-sm text-muted">
                        <input type="checkbox" wire:model="isQuestion" class="size-4 rounded border-edge text-brand-600 focus:ring-brand-600">
                        Mark as a question
                    </label>
                @else
                    <span class="text-xs text-muted">Replies to a question can be marked as the answer.</span>
                @endif

                <x-ui.button type="submit" class="w-auto" wire:loading.attr="disabled" wire:target="post">
                    {{ $replyToId ? 'Post reply' : 'Post' }}
                </x-ui.button>
            </div>
        </form>
    @else
        <p class="mt-4 rounded-control bg-chip px-4 py-3 text-sm text-muted">
            <a href="{{ route('login') }}" wire:navigate class="font-medium text-brand-fg underline underline-offset-2">Log in</a>
            to ask a question or join the discussion.
        </p>
    @endauth

    @if ($this->comments->isEmpty())
        <p class="mt-4 rounded-control bg-chip px-4 py-3 text-sm text-muted">
            No questions yet. {{ auth()->check() ? 'Ask the first one.' : '' }}
        </p>
    @else
        <div class="mt-5 space-y-4">
            @foreach ($this->comments as $comment)
                <article class="rounded-control border border-line bg-canvas p-4" wire:key="comment-{{ $comment->id }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.avatar :user="$comment->user" size="size-8" />
                        <span class="text-sm font-semibold">{{ $comment->user->name }}</span>
                        @if ($comment->user->isMentor() || $comment->user->isSuperadmin())
                            <span class="chip">{{ $comment->user->role->label() }}</span>
                        @endif
                        @if ($comment->isQuestion())
                            <x-ui.badge tone="doc">Question</x-ui.badge>
                        @endif
                        <time class="text-xs text-muted" datetime="{{ $comment->created_at->toIso8601String() }}">
                            {{ $comment->created_at->diffForHumans() }}
                        </time>
                        @auth
                            @if (auth()->id() !== $comment->user_id)
                                <livewire:report-button :reportable="$comment" :key="'report-step-comment-'.$comment->id" />
                            @endif
                        @endauth
                    </div>

                    <p class="mt-2 whitespace-pre-line text-sm text-fg">{{ $comment->body }}</p>

                    @auth
                        <button type="button" wire:click="reply({{ $comment->id }})" class="mt-2 text-xs font-medium text-brand-fg hover:underline">
                            Reply
                        </button>
                    @endauth

                    @if ($comment->replies->isNotEmpty())
                        <div class="mt-3 space-y-3 border-l border-line pl-4">
                            @foreach ($comment->replies as $reply)
                                <div wire:key="reply-{{ $reply->id }}">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.avatar :user="$reply->user" size="size-7" />
                                        <span class="text-sm font-semibold">{{ $reply->user->name }}</span>
                                        @if ($reply->user->isMentor() || $reply->user->isSuperadmin())
                                            <span class="chip">{{ $reply->user->role->label() }}</span>
                                        @endif
                                        @if ($reply->isAnswer())
                                            <x-ui.badge tone="free">Answer</x-ui.badge>
                                        @endif
                                        <time class="text-xs text-muted" datetime="{{ $reply->created_at->toIso8601String() }}">
                                            {{ $reply->created_at->diffForHumans() }}
                                        </time>
                                        @auth
                                            @if (auth()->id() !== $reply->user_id)
                                                <livewire:report-button :reportable="$reply" :key="'report-step-reply-'.$reply->id" />
                                            @endif
                                        @endauth
                                    </div>

                                    <p class="mt-1 whitespace-pre-line text-sm text-fg">{{ $reply->body }}</p>

                                    @if ($comment->isQuestion() && ! $reply->isAnswer())
                                        @can('markAnswer', $reply)
                                            <button type="button" wire:click="markAnswer({{ $reply->id }})" class="mt-1 text-xs font-medium text-brand-fg hover:underline">
                                                Mark as answer
                                            </button>
                                        @endcan
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</section>
