@props(['build' => null, 'step' => null])

@php
    $assistant = app(\App\Support\PlatformSettings::class);
    $assistantName = $assistant->assistantName();
    $assistantAvatar = $assistant->assistantAvatarUrl();
@endphp

<div
    data-beth
    data-name="{{ $assistantName }}"
    data-avatar="{{ $assistantAvatar }}"
    data-stream-url="{{ route('beth.stream') }}"
    data-conversations-url="{{ route('beth.conversations.index') }}"
    data-conversation-url="{{ route('beth.conversations.show', ['conversation' => '__ID__']) }}"
    data-build-id="{{ $build?->id }}"
    data-step-id="{{ $step?->id }}"
    data-highlight-open="{{ $build && $step ? '1' : '0' }}"
>
    <button
        type="button"
        data-beth-open
        class="fixed bottom-24 right-4 z-40 inline-flex items-center gap-2 rounded-pill border border-line bg-raised py-1.5 pl-1.5 pr-1.5 text-sm font-semibold text-fg shadow-lift transition hover:bg-chip sm:pr-4 md:bottom-6 md:right-6"
        aria-label="Ask {{ $assistantName }}"
    >
        <img src="{{ $assistantAvatar }}" alt="" class="size-9 rounded-full object-cover">
        <span class="hidden sm:inline">Ask {{ $assistantName }}</span>
    </button>

    <div data-beth-backdrop class="fixed inset-0 z-40 hidden bg-scrim" aria-hidden="true"></div>

    <aside
        data-beth-panel
        role="dialog"
        aria-modal="true"
        aria-labelledby="beth-title"
        tabindex="-1"
        class="fixed inset-x-0 bottom-0 z-50 hidden max-h-[86dvh] flex-col overflow-hidden rounded-t-sheet border border-line bg-raised shadow-lift md:inset-y-0 md:left-auto md:right-0 md:w-[420px] md:max-h-none md:rounded-none md:border-y-0 md:border-r-0"
    >
        <div class="flex items-center gap-2 border-b border-line px-4 py-3">
            <img src="{{ $assistantAvatar }}" alt="" class="size-10 shrink-0 rounded-full object-cover">
            <div class="min-w-0 flex-1">
                <h2 id="beth-title" class="truncate font-bold">{{ $assistantName }}</h2>
                <p data-beth-subtitle class="truncate text-xs text-muted">Your learning companion</p>
            </div>

            @auth
                <button type="button" data-beth-history-open class="icon-btn" aria-label="Saved conversations" title="Saved conversations">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M12 8v4l3 2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M3.05 11a9 9 0 1 1 .5 4" stroke-linecap="round"/>
                        <path d="M3 16v-5h5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <button type="button" data-beth-new class="icon-btn" aria-label="New chat" title="New chat">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" stroke-linecap="round"/>
                    </svg>
                </button>
            @endauth

            <button type="button" data-beth-close class="icon-btn" aria-label="Close {{ $assistantName }}">×</button>
        </div>

        <div data-beth-chat-view class="flex-1 overflow-y-auto px-4 py-4">
            <div data-beth-selection-wrap class="hidden rounded-control border border-line bg-chip px-3 py-2 text-sm text-muted">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-subtle">Selected</p>
                <p data-beth-selection class="mt-1 line-clamp-4 whitespace-pre-wrap"></p>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" data-beth-action="explain" class="chip hover:bg-brand-50">Explain this</button>
                <button type="button" data-beth-action="break_down" class="chip hover:bg-brand-50">Break this down</button>
                <button type="button" data-beth-action="step_by_step" class="chip hover:bg-brand-50">Give me step by step</button>
            </div>

            <div data-beth-thread class="mt-4 space-y-3" aria-live="polite"></div>

            <div data-beth-loading class="mt-4 hidden items-center gap-2 text-sm text-muted">
                <span class="inline-flex gap-1">
                    <span class="size-1.5 animate-pulse rounded-full bg-brand-600"></span>
                    <span class="size-1.5 animate-pulse rounded-full bg-brand-600 [animation-delay:120ms]"></span>
                    <span class="size-1.5 animate-pulse rounded-full bg-brand-600 [animation-delay:240ms]"></span>
                </span>
                {{ $assistantName }} is thinking…
            </div>

            <div data-beth-error class="mt-3 hidden rounded-control bg-danger-soft px-3 py-2 text-sm text-danger-ink"></div>

            @guest
                <p class="mt-4 rounded-control bg-chip px-3 py-2 text-xs text-muted">
                    Log in to save this conversation and continue it later.
                </p>
            @endguest
        </div>

        @auth
            <div data-beth-history-view class="hidden flex-1 overflow-y-auto px-4 py-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="font-bold">Saved conversations</h3>
                        <p class="mt-0.5 text-xs text-muted">Pick up any chat where you left off.</p>
                    </div>
                    <button type="button" data-beth-history-back class="text-sm font-semibold text-brand-fg hover:underline">
                        Back to chat
                    </button>
                </div>

                <p data-beth-history-loading class="mt-4 hidden text-sm text-muted">Loading conversations…</p>
                <p data-beth-history-empty class="mt-6 hidden rounded-control bg-chip px-3 py-3 text-sm text-muted">
                    No saved conversations yet. Ask {{ $assistantName }} something and it will appear here.
                </p>

                <div data-beth-history-list class="mt-4 space-y-2"></div>
            </div>
        @endauth

        <form data-beth-form data-beth-composer class="border-t border-line p-3">
            <label for="beth-question" class="sr-only">Ask {{ $assistantName }} a question</label>
            <div class="flex items-end gap-2">
                <textarea
                    id="beth-question"
                    data-beth-question
                    rows="2"
                    maxlength="1000"
                    class="field field-area min-h-11 flex-1 resize-none py-2"
                    placeholder="Ask {{ $assistantName }} anything about this Step…"
                ></textarea>
                <button type="submit" data-beth-send class="btn w-auto shrink-0 px-4">Ask</button>
            </div>
            <p class="mt-2 text-[11px] text-muted">Uses your Build, progress, Paths and Portfolio. Never shares private data.</p>
        </form>
    </aside>
</div>
