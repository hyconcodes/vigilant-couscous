<?php

use App\Models\Build;
use Livewire\Component;

new class extends Component
{
    public Build $build;

    public ?int $currentStepId = null;

    public function mount(Build $build, ?string $step = null): void
    {
        $visible = $build->isPublished()
            || (auth()->check() && (auth()->id() === $build->owner_id || auth()->user()->isSuperadmin()));

        abort_unless($visible, 404);

        $this->build = $build->load(['steps', 'topic', 'owner']);

        $accessible = $this->accessibleSteps();

        abort_if($accessible->isEmpty(), 403);

        if ($step !== null) {
            $requested = $this->build->steps->firstWhere('position', (int) $step);

            abort_if(! $requested, 404);
            abort_unless($accessible->contains('id', $requested->id), 403);

            $this->currentStepId = $requested->id;

            return;
        }

        $this->currentStepId = $accessible->first()->id;
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\Step>
     */
    public function accessibleSteps()
    {
        $user = auth()->user();
        $fullAccess = $this->build->isFree()
            || ($user && ($this->build->owner_id === $user->id || $user->isSuperadmin()));

        return $this->build->steps
            ->when(! $fullAccess, fn ($steps) => $steps->where('is_free_preview', true))
            ->values();
    }
};
?>

@php
    $accessible = $this->accessibleSteps();
    $current = $accessible->firstWhere('id', $this->currentStepId) ?? $accessible->first();
    $index = $accessible->search(fn ($step) => $step->id === $current->id);
    $previous = $index > 0 ? $accessible[$index - 1] : null;
    $next = $index < $accessible->count() - 1 ? $accessible[$index + 1] : null;
@endphp

<div class="mx-auto max-w-[1100px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('builds.show', $build) }}" wire:navigate class="text-sm font-medium text-brand-600 hover:underline">
                {{ $build->title }}
            </a>
            <span class="text-subtle">/</span>
            <span class="text-sm text-muted">Step {{ $current->position }} of {{ $build->steps->count() }}</span>
        </div>

        @php($previewOnly = $build->isPaid() && ! (auth()->check() && (auth()->id() === $build->owner_id || auth()->user()->isSuperadmin())))
        @if ($previewOnly)
            <x-ui.badge tone="free">Free preview</x-ui.badge>
        @endif
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-[260px_1fr]">
        <aside class="order-2 lg:order-1">
            <div class="card p-4">
                <h2 class="text-sm font-bold uppercase tracking-wide text-subtle">Steps</h2>

                <ol class="rail mt-4">
                    @foreach ($build->steps as $step)
                        @php($isAccessible = $accessible->contains('id', $step->id))
                        <li class="rail-item" data-state="{{ $step->id === $current->id ? 'current' : 'todo' }}">
                            @if ($isAccessible)
                                <a href="{{ route('learn.show', ['build' => $build, 'step' => $step->position]) }}" wire:navigate class="block">
                                    <span class="text-sm font-semibold">{{ $step->title }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">{{ $step->est_minutes }} min</span>
                                </a>
                            @else
                                <span class="block text-sm font-semibold text-muted">{{ $step->title }}</span>
                                <span class="mt-0.5 flex items-center gap-1 text-xs text-muted">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3" stroke-linecap="round"/></svg>
                                    Locked
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </aside>

        <main class="order-1 lg:order-2">
            <article class="card p-5 md:p-7">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="chip">Step {{ $current->position }}</span>
                    <h1 class="text-2xl font-bold tracking-tight">{{ $current->title }}</h1>
                    <span class="text-sm text-muted">{{ $current->est_minutes }} min</span>
                </div>

                <div class="mt-6 space-y-5">
                    @foreach ($current->blocks ?? [] as $block)
                        <x-block.renderer :block="$block" />
                    @endforeach
                </div>
            </article>

            <div class="mt-4 flex items-center justify-between gap-3">
                @if ($previous)
                    <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $previous->position]) }}" wire:navigate variant="secondary" class="w-auto">
                        Previous
                    </x-ui.button>
                @else
                    <span></span>
                @endif

                @if ($next)
                    <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $next->position]) }}" wire:navigate class="w-auto">
                        Next Step
                    </x-ui.button>
                @else
                    <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-auto">
                        Back to Build
                    </x-ui.button>
                @endif
            </div>
        </main>
    </div>
</div>
