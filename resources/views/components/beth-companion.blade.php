@props(['build', 'step'])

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
    data-build-id="{{ $build->id }}"
    data-step-id="{{ $step?->id }}"
>
    <button
        type="button"
        data-beth-open
        class="fixed bottom-24 right-4 z-40 inline-flex items-center gap-2 rounded-pill border border-line bg-raised py-1.5 pl-1.5 pr-4 text-sm font-semibold text-fg shadow-lift transition hover:bg-chip md:bottom-6 md:right-6"
        aria-label="Ask {{ $assistantName }}"
    >
        <img src="{{ $assistantAvatar }}" alt="" class="size-9 rounded-full object-cover">
        <span>Ask {{ $assistantName }}</span>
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
        <div class="flex items-center gap-3 border-b border-line px-4 py-3">
            <img src="{{ $assistantAvatar }}" alt="" class="size-10 rounded-full object-cover">
            <div class="min-w-0 flex-1">
                <h2 id="beth-title" class="truncate font-bold">{{ $assistantName }}</h2>
                <p class="text-xs text-muted">Your learning companion</p>
            </div>
            <button type="button" data-beth-close class="icon-btn" aria-label="Close {{ $assistantName }}">×</button>
        </div>

        <div class="flex-1 overflow-y-auto px-4 py-4">
            <div data-beth-selection-wrap class="hidden rounded-control border border-line bg-chip px-3 py-2 text-sm text-muted">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-subtle">Selected</p>
                <p data-beth-selection class="mt-1 line-clamp-4 whitespace-pre-wrap"></p>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" data-beth-action="explain" class="chip hover:bg-brand-50">Explain this</button>
                <button type="button" data-beth-action="break_down" class="chip hover:bg-brand-50">Break this down</button>
                <button type="button" data-beth-action="step_by_step" class="chip hover:bg-brand-50">Give me step by step</button>
            </div>

            <div data-beth-loading class="mt-4 hidden items-center gap-2 text-sm text-muted">
                <span class="inline-flex gap-1">
                    <span class="size-1.5 animate-pulse rounded-full bg-brand-600"></span>
                    <span class="size-1.5 animate-pulse rounded-full bg-brand-600 [animation-delay:120ms]"></span>
                    <span class="size-1.5 animate-pulse rounded-full bg-brand-600 [animation-delay:240ms]"></span>
                </span>
                {{ $assistantName }} is thinking…
            </div>

            <div data-beth-error class="mt-3 hidden rounded-control bg-danger-soft px-3 py-2 text-sm text-danger-ink"></div>

            <div data-beth-response class="lesson mt-4 text-sm" aria-live="polite"></div>
        </div>

        <form data-beth-form class="border-t border-line p-3">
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
