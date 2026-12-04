@props(['data'])

@php
    $kind = \App\Enums\CheckpointKind::tryFrom($data['kind'] ?? '') ?? \App\Enums\CheckpointKind::Reflect;
@endphp

<section class="card p-4 ring-1 ring-brand-100">
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold uppercase tracking-wide text-brand-600">Checkpoint</span>
        <x-ui.badge tone="locked">{{ $kind->label() }}</x-ui.badge>
        @if (($data['required'] ?? true))
            <span class="text-xs font-medium text-muted">Required</span>
        @endif
    </div>

    <p class="mt-2 text-sm font-medium text-ink">{{ $data['prompt'] ?? '' }}</p>

    @switch($kind)
        @case(\App\Enums\CheckpointKind::Confirm)
            <label class="mt-3 inline-flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" disabled class="size-4 rounded border-line">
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

    <p class="mt-2 text-xs text-muted">Preview only. Answers are saved in the learning player.</p>
</section>
