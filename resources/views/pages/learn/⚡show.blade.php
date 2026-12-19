<?php

use App\Actions\Learning\CompleteStep;
use App\Actions\Learning\SaveStepResponses;
use App\Actions\Learning\StartBuild;
use App\Actions\Learning\StoreStepScreenshot;
use App\Models\Build;
use App\Models\Step;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Build $build;

    public ?int $currentStepId = null;

    public ?int $blockedStepId = null;

    /** @var array<string, mixed> */
    public array $checkpointResponses = [];

    /** @var array<string, mixed> */
    public array $screenshotUploads = [];

    public string $saveStatus = 'saved';

    public bool $buildCompleted = false;

    public int $progressPercent = 0;

    /** @var list<int> */
    public array $completedStepIds = [];

    public function mount(Build $build, ?string $step = null): void
    {
        $visible = $build->isPublished()
            || (auth()->check() && (auth()->id() === $build->owner_id || auth()->user()->isSuperadmin() || auth()->user()->canAccessContent($build)));

        abort_unless($visible, 404);

        $this->build = $build->load(['steps', 'topic', 'owner']);

        $accessible = $this->accessibleSteps();

        if ($step !== null) {
            $requested = $this->build->steps->firstWhere('position', (int) $step);

            abort_if(! $requested, 404);

            if ($accessible->contains('id', $requested->id)) {
                $this->currentStepId = $requested->id;
            } else {
                $this->blockedStepId = $requested->id;
            }
        } elseif ($accessible->isNotEmpty()) {
            $this->currentStepId = $accessible->first()->id;
        }

        if (auth()->check() && $this->currentStep()) {
            app(StartBuild::class)->handle(auth()->user(), $this->build, $this->currentStep());
        }

        $this->refreshProgress();
        $this->loadResponses();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Step>
     */
    public function accessibleSteps()
    {
        return $this->build->accessibleStepsFor(auth()->user());
    }

    public function currentStep(): ?Step
    {
        return $this->build->steps->firstWhere('id', $this->currentStepId);
    }

    public function updated(string $name): void
    {
        if (str_starts_with($name, 'checkpointResponses.')) {
            $this->saveResponses();
        }

        if (str_starts_with($name, 'screenshotUploads.')) {
            $this->storeScreenshot(substr($name, strlen('screenshotUploads.')));
        }
    }

    public function saveResponses(): void
    {
        if (! auth()->check()) {
            return;
        }

        $step = $this->currentStep();

        if (! $step) {
            return;
        }

        $this->saveStatus = 'saving';

        try {
            app(SaveStepResponses::class)->handle(auth()->user(), $step, $this->checkpointResponses);
            $this->saveStatus = 'saved';
        } catch (\Throwable $exception) {
            $this->saveStatus = 'error';
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Could not save your answers.');
        }
    }

    public function storeScreenshot(string $blockId): void
    {
        if (! auth()->check()) {
            return;
        }

        $step = $this->currentStep();
        $file = $this->screenshotUploads[$blockId] ?? null;

        if (! $step || ! $file) {
            return;
        }

        $this->validate([
            'screenshotUploads.'.$blockId => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:30720'],
        ]);

        $this->saveStatus = 'saving';

        try {
            $metadata = app(StoreStepScreenshot::class)->handle(
                auth()->user(),
                $this->build,
                $step,
                $blockId,
                $file,
            );

            $this->checkpointResponses[$blockId] = $metadata;
            unset($this->screenshotUploads[$blockId]);
            $this->saveStatus = 'saved';
            $this->dispatch('toast', type: 'success', message: 'Screenshot saved.');
        } catch (ValidationException $exception) {
            $this->saveStatus = 'error';
            $this->addError(
                'screenshotUploads.'.$blockId,
                collect($exception->errors())->flatten()->first() ?? 'The screenshot is not valid.',
            );
        } catch (\Throwable $exception) {
            $this->saveStatus = 'error';
            report($exception);
            $this->addError('screenshotUploads.'.$blockId, 'The screenshot could not be saved. Please try again.');
        }
    }

    public function removeScreenshot(string $blockId): void
    {
        if (! auth()->check()) {
            return;
        }

        $step = $this->currentStep();

        if (! $step) {
            return;
        }

        try {
            app(StoreStepScreenshot::class)->delete(auth()->user(), $this->build, $step, $blockId);
            unset($this->screenshotUploads[$blockId]);
            $this->checkpointResponses[$blockId] = null;
            $this->saveStatus = 'saved';
            $this->dispatch('toast', type: 'success', message: 'Screenshot removed.');
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Could not remove the screenshot.');
        }
    }

    public function markStepDone(): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $step = $this->currentStep();

        if (! $step) {
            return;
        }

        $this->saveResponses();

        if ($this->saveStatus === 'error') {
            $this->dispatch('toast', type: 'error', message: 'Your answers are not saved yet.');

            return;
        }

        try {
            app(CompleteStep::class)->handle(auth()->user(), $this->build, $step);
        } catch (ValidationException $exception) {
            $this->addError('checkpoints', $exception->errors()['checkpoints'][0] ?? 'Answer the required Checkpoints.');
            $this->dispatch('toast', type: 'error', message: 'Answer the required Checkpoints first.');

            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Could not mark this Step done.');

            return;
        }

        $this->refreshProgress();
        $this->loadResponses();

        $next = $this->accessibleSteps()
            ->first(fn (Step $candidate): bool => $candidate->position > $step->position);

        if ($next) {
            session()->flash('status', 'Step done. Nice.');
            $this->redirect(route('learn.show', ['build' => $this->build, 'step' => $next->position]));

            return;
        }

        if ($this->buildCompleted) {
            session()->flash('status', 'Build finished. Add your Showcase.');
            $this->redirect(route('showcases.edit', $this->build));

            return;
        }

        $this->dispatch(
            'toast',
            type: 'success',
            message: 'Step done.',
        );
    }

    public function isCompleted(Step $step): bool
    {
        return in_array($step->id, $this->completedStepIds, true);
    }

    private function refreshProgress(): void
    {
        $this->completedStepIds = auth()->check()
            ? $this->build->completedStepIdsFor(auth()->user())
            : [];

        $accessibleIds = $this->accessibleSteps()->pluck('id')->all();
        $completedAccessible = count(array_intersect($this->completedStepIds, $accessibleIds));

        $this->progressPercent = $accessibleIds === []
            ? 0
            : (int) round($completedAccessible / count($accessibleIds) * 100);

        $this->buildCompleted = auth()->check()
            && count($this->completedStepIds) >= $this->build->steps->count();
    }

    private function loadResponses(): void
    {
        $this->checkpointResponses = [];

        $step = $this->currentStep();

        if (! $step) {
            return;
        }

        $progress = auth()->check() ? $step->progressFor(auth()->user()) : null;
        $responses = $progress?->responses ?? [];

        foreach ($step->checkpointBlocks() as $block) {
            $id = $block['id'] ?? null;

            if (! is_string($id) || $id === '') {
                continue;
            }

            $default = match ($block['data']['kind'] ?? 'reflect') {
                'confirm' => false,
                'screenshot' => null,
                default => '',
            };
            $this->checkpointResponses[$id] = $responses[$id] ?? $default;
        }
    }
};
?>

@php
    $accessible = $this->accessibleSteps();
    $current = $accessible->firstWhere('id', $this->currentStepId) ?? $accessible->first();
    $blocked = $this->blockedStepId ? $this->build->steps->firstWhere('id', $this->blockedStepId) : null;
    $index = $current ? $accessible->search(fn ($step) => $step->id === $current->id) : -1;
    $previous = $index > 0 ? $accessible[$index - 1] : null;
    $next = $current && $index < $accessible->count() - 1 ? $accessible[$index + 1] : null;
    $currentCompleted = $current ? $this->isCompleted($current) : false;
    $doneCount = count(array_intersect($this->completedStepIds, $accessible->pluck('id')->all()));
@endphp

<div>
@if (! $current)
    <div class="mx-auto max-w-[900px] px-4 py-8 md:px-6 md:py-12">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('builds.show', $build) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                {{ $build->title }}
            </a>
            @if ($blocked)
                <span class="text-subtle">/</span>
                <span class="text-sm text-muted">Step {{ $blocked->position }}</span>
            @endif
        </div>

        @if ($blocked)
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold tracking-[-0.01em]">{{ $blocked->title }}</h1>
                <x-ui.badge tone="locked">Locked</x-ui.badge>
            </div>
        @endif

        <div id="paywall" class="mt-6 scroll-mt-20">
            <x-ui.paywall-sheet />
        </div>
    </div>
@else
<div class="mx-auto max-w-[1100px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-wrap items-center justify-between gap-3 md:mx-auto md:w-full md:max-w-[760px] lg:mx-0 lg:max-w-none">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('builds.show', $build) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                {{ $build->title }}
            </a>
            <span class="text-subtle">/</span>
            <span class="text-sm text-muted tabular-nums">Step {{ $current->position }} of {{ $build->steps->count() }}</span>
            @if ($build->origin === \App\Enums\BuildOrigin::AiLearner)
                <x-ui.badge tone="ai">AI-generated</x-ui.badge>
            @elseif ($build->ai_assisted)
                <x-ui.badge tone="ai">AI-assisted</x-ui.badge>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @auth
                <span class="text-xs text-muted" aria-live="polite">
                    {{ $saveStatus === 'saving' ? 'Saving…' : ($saveStatus === 'saved' ? 'Saved' : 'Not saved') }}
                </span>
            @endauth
        </div>
    </div>

    <div class="mt-3 flex items-center gap-3 md:mx-auto md:w-full md:max-w-[760px] lg:mx-0 lg:max-w-none">
        <div class="progress flex-1" role="progressbar" aria-label="Build progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPercent }}">
            <span style="width: {{ $progressPercent }}%"></span>
        </div>
        <span class="shrink-0 text-xs text-muted tabular-nums">{{ $doneCount }} of {{ $accessible->count() }} done</span>
    </div>

    <div class="mt-3 flex justify-end md:mx-auto md:w-full md:max-w-[760px] lg:mx-0 lg:max-w-none">
        <livewire:build-save :build="$build" :key="'build-save-'.$build->id" />
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-[260px_1fr]">
        <aside class="order-2 min-w-0 md:mx-auto md:w-full md:max-w-[760px] lg:order-1 lg:mx-0 lg:max-w-none lg:sticky lg:top-24 lg:self-start">
            <div class="card p-4 lg:max-h-[calc(100dvh-7rem)] lg:overflow-y-auto">
                <h2 class="text-sm font-bold uppercase tracking-wide text-subtle">Steps</h2>

                <ol class="rail mt-4">
                    @foreach ($build->steps as $step)
                        @php($isAccessible = $accessible->contains('id', $step->id))
                        @php($isDone = $this->isCompleted($step))
                        <li
                            wire:key="step-rail-{{ $step->id }}"
                            class="rail-item"
                            data-state="{{ $isDone ? 'done' : ($step->id === $current->id ? 'current' : 'todo') }}"
                        >
                            @if ($isAccessible)
                                <a
                                    href="{{ route('learn.show', ['build' => $build, 'step' => $step->position]) }}"
                                    wire:navigate
                                    class="block"
                                    @if ($step->id === $current->id) aria-current="step" @endif
                                >
                                    <span class="text-sm font-semibold">{{ $step->title }}</span>
                                    <span class="mt-0.5 block text-xs text-muted">
                                        {{ $step->est_minutes }} min
                                        @if ($isDone)
                                            · Done
                                        @endif
                                    </span>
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

        <section class="order-1 min-w-0 md:mx-auto md:w-full md:max-w-[760px] lg:order-2 lg:mx-0 lg:max-w-none" aria-label="Step content">
            <article class="card p-5 md:p-7">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="chip">Step {{ $current->position }}</span>
                    <h1 class="text-2xl font-bold tracking-[-0.01em]">{{ $current->title }}</h1>
                    <span class="text-sm text-muted">{{ $current->est_minutes }} min</span>
                    @if ($currentCompleted)
                        <x-ui.badge tone="free">Done</x-ui.badge>
                    @endif
                </div>

                @error('checkpoints')
                    <x-ui.alert tone="danger" class="mt-4">{{ $message }}</x-ui.alert>
                @enderror

                <div class="mt-6 space-y-5">
                    @foreach ($current->blocks ?? [] as $block)
                        @if (($block['type'] ?? null) === 'checkpoint')
                            @php($blockId = $block['id'] ?? '')
                            @php($response = $this->checkpointResponses[$blockId] ?? null)
                            @php($screenshotUrl = is_array($response) && ! empty($response['path'])
                                ? route('learn.evidence', ['build' => $build, 'step' => $current, 'block' => $blockId])
                                : null)
                            <x-block.checkpoint
                                :data="$block['data'] ?? []"
                                :interactive="auth()->check()"
                                :model="'checkpointResponses.'.$block['id']"
                                :block-id="$blockId"
                                :upload-model="'screenshotUploads.'.$blockId"
                                :screenshot-url="$screenshotUrl"
                                remove-action="removeScreenshot"
                                :preview="false"
                            />
                        @else
                            <x-block.renderer :block="$block" />
                        @endif
                    @endforeach
                </div>
            </article>

            @if ($buildCompleted)
                <section class="card mt-4 border border-success-soft p-5">
                    <h2 class="text-lg font-bold">Build finished. Nice.</h2>
                    <p class="mt-1 text-sm text-muted">
                        Your progress is saved. You can review any Step, and your Portfolio will grow from here.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-auto">
                            Back to Build
                        </x-ui.button>
                    </div>
                </section>
            @endif

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                @if ($previous)
                    <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $previous->position]) }}" wire:navigate variant="secondary" class="w-auto">
                        Previous
                    </x-ui.button>
                @else
                    <span></span>
                @endif

                <div class="flex w-full flex-wrap items-center gap-2 md:w-auto">
                    @auth
                        @if ($currentCompleted && $next)
                            <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $next->position]) }}" wire:navigate>
                                Next Step
                            </x-ui.button>
                        @elseif (! $currentCompleted)
                            <x-ui.button
                                type="button"
                                wire:click="markStepDone"
                                wire:loading.attr="disabled"
                                wire:target="markStepDone"
                            >
                                <span wire:loading.remove wire:target="markStepDone">Mark step done</span>
                                <span wire:loading wire:target="markStepDone">Saving…</span>
                            </x-ui.button>
                        @endif
                    @else
                        <x-ui.button href="{{ route('login') }}" wire:navigate>
                            Log in to track progress
                        </x-ui.button>
                    @endauth

                    @if (! $next && ! $buildCompleted)
                        <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-auto">
                            Back to Build
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </section>

        <section class="order-3 mt-6 min-w-0 md:mx-auto md:w-full md:max-w-[760px] lg:col-start-2 lg:mx-0 lg:mt-0 lg:max-w-none" aria-label="Questions and comments">
            <livewire:step-comments :step="$current" :key="'step-comments-'.$current->id" />
        </section>
    </div>

    @if (! auth()->check() || auth()->user()->hasVerifiedEmail())
        <x-beth-companion :build="$build" :step="$current" />
    @endif
</div>
@endif
</div>
