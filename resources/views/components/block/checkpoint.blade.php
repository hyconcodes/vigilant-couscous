@props([
    'data',
    'interactive' => false,
    'model' => null,
    'preview' => false,
    'blockId' => null,
    'uploadModel' => null,
    'screenshotUrl' => null,
    'removeAction' => 'removeScreenshot',
])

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

            @case(\App\Enums\CheckpointKind::Screenshot)
                <div class="mt-3 space-y-3">
                    @if ($screenshotUrl)
                        <img
                            src="{{ $screenshotUrl }}"
                            alt="Your uploaded screenshot"
                            class="max-h-80 w-auto rounded-control border border-line object-contain"
                        >
                        <button
                            type="button"
                            wire:click="{{ $removeAction }}('{{ $blockId }}')"
                            class="text-sm font-medium text-danger-ink hover:underline"
                        >
                            Remove screenshot
                        </button>
                    @endif

                    <div>
                        <label for="checkpoint_screenshot_{{ $blockId }}" class="block text-sm font-medium text-fg">
                            {{ $screenshotUrl ? 'Replace screenshot' : 'Upload a screenshot' }}
                        </label>
                        <input
                            id="checkpoint_screenshot_{{ $blockId }}"
                            type="file"
                            wire:model="{{ $uploadModel }}"
                            accept="image/jpeg,image/png,image/webp"
                            class="mt-1.5 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg @error('screenshotUploads.'.$blockId) field-error @enderror"
                        >
                        <p class="mt-1.5 text-xs text-muted">PNG, JPG or WebP, up to 30 MB.</p>
                        @error('screenshotUploads.'.$blockId)
                            <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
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

            @case(\App\Enums\CheckpointKind::Screenshot)
                <input type="file" disabled class="mt-3 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg">
                <p class="mt-1.5 text-xs text-muted">The learner uploads a screenshot before completing this Step.</p>
                @break

            @default
                <textarea rows="3" disabled class="field field-area mt-3" placeholder="Your reflection"></textarea>
        @endswitch

        <p class="mt-2 text-xs text-muted">
            {{ $preview ? 'Preview only. Answers are saved in the learning player.' : 'Log in to save your answer.' }}
        </p>
    @endif
</section>
