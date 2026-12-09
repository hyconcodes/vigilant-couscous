<?php

use App\Models\Build;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public Build $build;

    public function mount(Build $build): void
    {
        Gate::authorize('preview', $build);

        $this->build = $build->load(['steps', 'topic', 'owner']);
    }
};
?>

<div class="mx-auto max-w-[1000px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('studio.builds.edit', $build) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                Back to builder
            </a>
            <x-ui.status-badge :status="$build->status" />
            <x-ui.badge tone="locked">Preview</x-ui.badge>
        </div>

        @if ($build->isPublished())
            <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-auto">
                Public page
            </x-ui.button>
        @endif
    </div>

    <header class="mt-6 grid gap-6 md:grid-cols-[1.2fr_1fr] md:items-center">
        <div class="space-y-3">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">{{ $build->topic?->name }}</p>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">{{ $build->title }}</h1>
            <p class="text-muted">{{ $build->summary }}</p>

            <div class="flex flex-wrap items-center gap-2 text-sm text-muted">
                <span>{{ $build->level->label() }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $build->steps->count() }} {{ \Illuminate\Support\Str::plural('Step', $build->steps->count()) }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ $build->totalMinutes() }} min</span>
                <x-ui.access-badge :item="$build" />
            </div>
        </div>

        <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" />
    </header>

    <div class="mt-10 space-y-10">
        @foreach ($build->steps as $step)
            <section wire:key="preview-step-{{ $step->id }}" class="space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="chip">Step {{ $step->position }}</span>
                    <h2 class="text-xl font-bold">{{ $step->title }}</h2>
                    <span class="text-sm text-muted">{{ $step->est_minutes }} min</span>
                    @if ($step->is_free_preview)
                        <x-ui.badge tone="free">Free preview</x-ui.badge>
                    @endif
                </div>

                @foreach ($step->blocks ?? [] as $block)
                    <x-block.renderer :block="$block" />
                @endforeach
            </section>
        @endforeach
    </div>
</div>
