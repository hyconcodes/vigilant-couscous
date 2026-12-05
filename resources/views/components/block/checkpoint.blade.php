@props(['data', 'interactive' => false, 'model' => null, 'preview' => false])

@php
    $kind = \App\Enums\CheckpointKind::tryFrom($data['kind'] ?? '') ?? \App\Enums\CheckpointKind::Reflect;
    $prompt = $data['prompt'] ?? '';
@endphp

<section class="card p-4 ring-1 ring-brand-100">
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold uppercase tracking-wide text-brand-fg">Checkpoint</span>
        <x-ui.badge tone="locked">{{ $kind->label() }}</x-ui.badge>
        @if (($data['required'] ?? true))
            <span class="text-xs font-medium text-muted">Required</span>
        @endif
    </div>

    <p class="mt-2 text-sm font-medium text-fg">{{ $prompt }}</p>

    @if ($interactive && $model)
        @switch($kind)
            @case(\App\Enums\CheckpointKind::Confirm)
                <label class="mt-3 inline-flex items-center gap-2 text-sm text-muted">
                    <input
                        type="checkbox"
                        wire:model.live="{{ $model }}"
                        class="size-4 rounded border-edge text-brand-600 focus:ring-brand-600"
                        aria-label="{{ $prompt }}"
                    >
                    I did this
                </label>
                @break

            @case(\App\Enums\CheckpointKind::Link)
                <input
                    type="url"
                    wire:model.live.debounce.800ms="{{ $model }}"
                    class="field mt-3 @error($model) field-error @enderror"
                    placeholder="https://"
                    aria-label="{{ $prompt }}"
                >
                @break

            @case(\App\Enums\CheckpointKind::ShortAnswer)
                <input
                    type="text"
                    wire:model.live.debounce.800ms="{{ $model }}"
                    class="field mt-3 @error($model) field-error @enderror"
                    placeholder="Your answer"
                    aria-label="{{ $prompt }}"
                >
                @break

            @default
                <textarea
                    rows="4"
                    wire:model.live.debounce.800ms="{{ $model }}"
                    class="field field-area mt-3 @error($model) field-error @enderror"
                    placeholder="Your reflection"
                    aria-label="{{ $prompt }}"
                ></textarea>
        @endswitch

        @error($model)
            <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror
    @else
        @switch($kind)
            @case(\App\Enums\CheckpointKind::Confirm)
                <label class="mt-3 inline-flex items-center gap-2 text-sm text-muted">
                    <input type="checkbox" disabled class="size-4 rounded border-edge">
                    I did this
                </label>
                @break

            @case(\App\Enums\CheckpointKind::Link)
                <input type="url" disabled class="field mt-3" placeholder="https://">
                @break

            @case(\App\Enums\CheckpointKind::ShortAnswer)
                <input type="text" disabled class="field mt-3" placeholder="Your answer">
                @break

            @default
                <textarea rows="3" disabled class="field field-area mt-3" placeholder="Your reflection"></textarea>
        @endswitch

        <p class="mt-2 text-xs text-muted">
            {{ $preview ? 'Preview only. Answers are saved in the learning player.' : 'Log in to save your answer.' }}
        </p>
    @endif
</section>
