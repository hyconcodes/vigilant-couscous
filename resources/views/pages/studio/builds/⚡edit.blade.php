<?php

use App\Actions\Ai\QueueAiGeneration;
use App\Actions\Content\DeleteBuild;
use App\Actions\Content\PublishBuild;
use App\Actions\Content\SaveBuildDraft;
use App\Actions\Content\UnpublishBuild;
use App\Ai\AiQuota;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\BlockType;
use App\Enums\CalloutTone;
use App\Enums\CheckpointKind;
use App\Enums\Level;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\Step;
use App\Models\Topic;
use App\Support\Content\BlockSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Build $build;

    public string $title = '';

    public string $slug = '';

    public string $summary = '';

    public string $level = 'beginner';

    public int $topicId = 0;

    public string $access = 'pass';

    public string $visibility = 'public';

    public string $status = 'draft';

    public bool $slugLocked = false;

    public ?string $coverPath = null;

    public $cover = null;

    /** @var array<int, array{id: int|null, key: string, title: string, est_minutes: int, is_free_preview: bool, blocks: array<int, mixed>}> */
    public array $steps = [];

    public int $selectedStepIndex = 0;

    /** @var array<string, mixed> */
    public array $blockUploads = [];

    public string $saveState = 'saved';

    /** @var array<int, string> */
    public array $checklist = [];

    public string $aiInstruction = '';

    public bool $suggestImages = true;

    public ?int $aiGenerationId = null;

    public string $aiStatus = '';

    public string $aiError = '';

    public function mount(Build $build): void
    {
        Gate::authorize('update', $build);

        $this->build = $build->load('steps');
        $this->title = $build->title;
        $this->slug = $build->slug;
        $this->summary = $build->summary;
        $this->level = $build->level->value;
        $this->topicId = $build->topic_id;
        $this->access = $build->access->value;
        $this->visibility = $build->visibility->value;
        $this->status = $build->status->value;
        $this->slugLocked = $build->isPublished();
        $this->coverPath = $build->cover_path;
        $this->steps = $this->builderSteps($build);

        if ($this->steps === []) {
            $this->addStep(false);
        }
    }

    #[Computed]
    public function topics()
    {
        return Topic::query()->orderBy('position')->get();
    }

    #[Computed]
    public function aiRemaining(): ?int
    {
        return app(AiQuota::class)->remaining(auth()->user(), AiGenerationKind::PublisherStepBlocks);
    }

    public function updated(string $name): void
    {
        if (str_starts_with($name, 'blockUploads.')) {
            $this->storeBlockUpload(substr($name, strlen('blockUploads.')));

            return;
        }

        $fields = ['title', 'slug', 'summary', 'level', 'topicId', 'access', 'visibility'];

        if (in_array($name, $fields, true) || str_starts_with($name, 'steps.')) {
            $this->saveDraft();
        }
    }

    public function updatedCover(): void
    {
        $this->validate(['cover' => ['nullable', 'image', 'max:30720']]);

        if (! $this->cover) {
            return;
        }

        try {
            $path = $this->cover->store('covers/'.$this->build->id, 'r2');
        } catch (\Throwable) {
            $path = false;
        }

        if (! $path) {
            $this->addError('cover', 'Upload failed. Check the Cloudflare R2 configuration.');
            $this->dispatch('toast', type: 'error', message: 'Cover upload failed.');

            return;
        }

        if ($this->coverPath) {
            try {
                Storage::disk('r2')->delete($this->coverPath);
            } catch (\Throwable) {
                // The new cover is already saved; a leftover old file is harmless.
            }
        }

        $this->coverPath = $path;
        $this->cover = null;
        $this->saveDraft();
    }

    public function selectStep(int $index): void
    {
        if (isset($this->steps[$index])) {
            $this->selectedStepIndex = $index;
        }
    }

    public function addStep(bool $save = true): void
    {
        $text = BlockSchema::blank(BlockType::Text);
        $text['data']['markdown'] = '';

        $checkpoint = BlockSchema::blank(BlockType::Checkpoint);
        $checkpoint['data']['prompt'] = 'What did you do in this Step?';

        $this->steps[] = [
            'id' => null,
            'key' => 'step-'.Str::uuid(),
            'title' => 'New Step',
            'est_minutes' => 10,
            'is_free_preview' => false,
            'blocks' => [$text, $checkpoint],
        ];

        $this->selectedStepIndex = array_key_last($this->steps);

        if ($save) {
            $this->saveDraft();
        }
    }

    public function removeStep(int $index): void
    {
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);

        if ($this->steps === []) {
            $this->addStep(false);
        }

        $this->selectedStepIndex = min($this->selectedStepIndex, count($this->steps) - 1);
        $this->saveDraft();
    }

    public function reorderSteps(string $key, int $position): void
    {
        $index = collect($this->steps)->search(fn (array $step): bool => $step['key'] === $key);

        if ($index === false) {
            return;
        }

        $step = array_splice($this->steps, $index, 1)[0];
        array_splice($this->steps, $position, 0, [$step]);

        $this->selectedStepIndex = min($this->selectedStepIndex, count($this->steps) - 1);
        $this->saveDraft();
    }

    public function addBlock(string $type): void
    {
        if (! in_array($type, BlockType::values(), true)) {
            return;
        }

        $blocks = $this->steps[$this->selectedStepIndex]['blocks'] ?? [];
        $last = end($blocks);

        if (is_array($last) && ($last['type'] ?? null) === 'checkpoint') {
            array_splice($blocks, max(0, count($blocks) - 1), 0, [BlockSchema::blank($type)]);
        } else {
            $blocks[] = BlockSchema::blank($type);
        }

        $this->steps[$this->selectedStepIndex]['blocks'] = array_values($blocks);
        $this->saveDraft();
    }

    public function removeBlock(int $index): void
    {
        unset($this->steps[$this->selectedStepIndex]['blocks'][$index]);
        $this->steps[$this->selectedStepIndex]['blocks'] = array_values($this->steps[$this->selectedStepIndex]['blocks']);
        $this->saveDraft();
    }

    public function reorderBlocks(string $id, int $position): void
    {
        $blocks = $this->steps[$this->selectedStepIndex]['blocks'] ?? [];
        $index = collect($blocks)->search(fn (array $block): bool => ($block['id'] ?? null) === $id);

        if ($index === false) {
            return;
        }

        $block = array_splice($blocks, $index, 1)[0];
        array_splice($blocks, $position, 0, [$block]);

        $this->steps[$this->selectedStepIndex]['blocks'] = array_values($blocks);
        $this->saveDraft();
    }

    public function saveDraft(): void
    {
        $this->saveState = 'saving';

        try {
            $build = app(SaveBuildDraft::class)->handle($this->build, $this->buildData(), $this->steps);

            $this->build = $build;
            $this->title = $build->title;

            foreach ($build->steps->values() as $index => $step) {
                if (! isset($this->steps[$index])) {
                    continue;
                }

                $this->steps[$index]['id'] = $step->id;
                $this->steps[$index]['blocks'] = is_array($step->blocks) ? $step->blocks : [];
            }

            $this->slug = $build->slug;
            $this->status = $build->status->value;
            $this->saveState = 'saved';
        } catch (\Throwable $exception) {
            $this->saveState = 'error';
            report($exception);
        }
    }

    public function publish(): void
    {
        Gate::authorize('publish', $this->build);

        $this->saveDraft();
        $this->build = $this->build->refresh()->load('steps');

        try {
            $this->build = app(PublishBuild::class)->handle($this->build, auth()->user());
            $this->status = $this->build->status->value;
            $this->slugLocked = true;
            $this->checklist = [];
            $this->dispatch('toast', type: 'success', message: $this->status === 'pending_review'
                ? 'Submitted for review. It becomes public after approval.'
                : 'Published. The Build is now visible on its public page.');
        } catch (ValidationException $exception) {
            $this->checklist = $exception->errors()['checklist'] ?? ['Fix the checklist before publishing.'];
        }
    }

    public function unpublish(): void
    {
        Gate::authorize('unpublish', $this->build);

        $this->build = app(UnpublishBuild::class)->handle($this->build);
        $this->status = $this->build->status->value;
        $this->dispatch('toast', type: 'success', message: 'Unpublished. Existing links will show that it is not available.');
    }

    public function assistSelectedStep(QueueAiGeneration $queue): void
    {
        Gate::authorize('update', $this->build);

        $this->saveDraft();

        if ($this->saveState === 'error') {
            $this->aiError = 'Save the Build before asking AI to edit a Step.';

            return;
        }

        $this->build = $this->build->refresh()->load('steps');
        $this->steps = $this->builderSteps($this->build);

        $index = $this->selectedStepIndex;
        $stepId = $this->steps[$index]['id'] ?? null;

        if (! $stepId) {
            $this->aiError = 'Add a Step first.';

            return;
        }

        $step = Step::query()->find($stepId);

        if (! $step) {
            $this->aiError = 'That Step could not be found.';

            return;
        }

        $existingBlocks = is_array($step->blocks) ? $step->blocks : [];
        $kind = $existingBlocks === []
            ? AiGenerationKind::PublisherStepBlocks
            : AiGenerationKind::PublisherRewrite;

        $instruction = trim($this->aiInstruction);

        if ($instruction === '') {
            $instruction = 'Make this Step clearer, more practical and easier to follow.';
        }

        try {
            $generation = $queue->handle(auth()->user(), $kind, [
                'build_title' => $this->title,
                'build_summary' => $this->summary,
                'level' => $this->level,
                'topic' => Topic::query()->find($this->topicId)?->name,
                'step_title' => $step->title,
                'instruction' => $instruction,
                'blocks' => $existingBlocks,
                'step_id' => $step->id,
                'suggest_images' => $this->suggestImages,
            ], $step);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $this->aiGenerationId = $generation->id;
        $this->aiStatus = $generation->status->value;
        $this->aiError = '';
        unset($this->aiRemaining);
    }

    public function checkAiGeneration(): void
    {
        if (! $this->aiGenerationId) {
            return;
        }

        $generation = AiGeneration::query()
            ->where('user_id', auth()->id())
            ->find($this->aiGenerationId);

        if (! $generation) {
            $this->aiGenerationId = null;

            return;
        }

        $this->aiStatus = $generation->status->value;

        if ($generation->status === AiGenerationStatus::Failed) {
            $this->aiError = $generation->error ?: 'AI assist failed. Try again.';

            return;
        }

        if ($generation->status !== AiGenerationStatus::Succeeded) {
            return;
        }

        $this->build = $this->build->refresh()->load('steps');
        $this->steps = $this->builderSteps($this->build);
        $this->aiGenerationId = null;
        $this->aiInstruction = '';
        $this->aiError = '';
        unset($this->aiRemaining);
        $this->dispatch('toast', type: 'success', message: 'AI draft applied to this Step. Review it before publishing.');
    }

    public function deleteBuild(): void
    {
        Gate::authorize('delete', $this->build);

        app(DeleteBuild::class)->handle($this->build);

        session()->flash('status', 'Build deleted.');

        $this->redirect(route('studio.dashboard'));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildData(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'level' => $this->level,
            'topic_id' => $this->topicId,
            'access' => $this->access,
            'visibility' => $this->visibility,
            'cover_path' => $this->coverPath,
        ];
    }

    /**
     * @return array<int, array{id: int|null, key: string, title: string, est_minutes: int, is_free_preview: bool, blocks: array<int, mixed>}>
     */
    private function builderSteps(Build $build): array
    {
        return $build->steps->values()->map(fn (Step $step): array => [
            'id' => $step->id,
            'key' => 'step-'.$step->id,
            'title' => $step->title,
            'est_minutes' => $step->est_minutes,
            'is_free_preview' => $step->is_free_preview,
            'blocks' => is_array($step->blocks) ? $step->blocks : [],
        ])->all();
    }

    private function storeBlockUpload(string $blockId): void
    {
        $file = $this->blockUploads[$blockId] ?? null;

        if (! $file) {
            return;
        }

        $this->validate([
            'blockUploads.'.$blockId => ['image', 'max:30720'],
        ]);

        $dimensions = @getimagesize($file->getRealPath());
        $width = is_array($dimensions) ? (int) $dimensions[0] : null;
        $height = is_array($dimensions) ? (int) $dimensions[1] : null;

        try {
            $path = $file->store('builds/'.$this->build->id.'/blocks', 'r2');
        } catch (\Throwable) {
            $path = false;
        }

        if (! $path) {
            $this->addError('blockUploads.'.$blockId, 'Upload failed. Check the Cloudflare R2 configuration.');

            return;
        }

        foreach ($this->steps as $stepIndex => $step) {
            foreach (($step['blocks'] ?? []) as $blockIndex => $block) {
                if (($block['id'] ?? null) === $blockId) {
                    $this->steps[$stepIndex]['blocks'][$blockIndex]['data']['path'] = $path;
                    $this->steps[$stepIndex]['blocks'][$blockIndex]['data']['width'] = $width;
                    $this->steps[$stepIndex]['blocks'][$blockIndex]['data']['height'] = $height;
                }
            }
        }

        unset($this->blockUploads[$blockId]);
        $this->saveDraft();
    }

    public function removeBlockImage(int $blockIndex): void
    {
        $block = $this->steps[$this->selectedStepIndex]['blocks'][$blockIndex] ?? null;

        if (! is_array($block) || ($block['type'] ?? null) !== BlockType::Image->value) {
            return;
        }

        $path = $block['data']['path'] ?? null;

        if (is_string($path) && $path !== '') {
            try {
                Storage::disk('r2')->delete($path);
            } catch (\Throwable) {
                // The block still needs to be cleared.
            }
        }

        $this->steps[$this->selectedStepIndex]['blocks'][$blockIndex]['data']['path'] = '';
        $this->steps[$this->selectedStepIndex]['blocks'][$blockIndex]['data']['width'] = null;
        $this->steps[$this->selectedStepIndex]['blocks'][$blockIndex]['data']['height'] = null;
        $this->saveDraft();
    }
};
?>

<div class="mx-auto max-w-[1280px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('studio.dashboard') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                    Studio
                </a>
                <span class="text-subtle">/</span>
                <x-ui.status-badge :status="$status" />
                <span class="text-xs text-muted">
                    {{ $saveState === 'saving' ? 'Saving…' : ($saveState === 'saved' ? 'Saved' : 'Save failed') }}
                </span>
            </div>
            <h1 class="mt-1 truncate text-2xl font-bold tracking-[-0.01em]">{{ $title ?: 'Untitled Build' }}</h1>
            @if ($build->review_note)
                <p class="mt-2 rounded-control border border-line bg-canvas px-3 py-2 text-sm text-muted">
                    <span class="font-semibold text-fg">Review note:</span> {{ $build->review_note }}
                </p>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            <x-ui.button href="{{ route('studio.builds.preview', $build) }}" wire:navigate variant="secondary" class="w-auto">
                Preview
            </x-ui.button>

            @if ($status === 'published')
                <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-auto">
                    View public page
                </x-ui.button>
                <x-ui.button type="button" wire:click="unpublish" variant="secondary" class="w-auto">
                    Unpublish
                </x-ui.button>
                @unless (auth()->user()->isSuperadmin())
                    <x-ui.button type="button" wire:click="publish" variant="secondary" class="w-auto">
                        Submit changes for review
                    </x-ui.button>
                @endunless
            @else
                <x-ui.button type="button" wire:click="publish" class="w-auto">
                    {{ auth()->user()->isSuperadmin() ? 'Publish' : 'Submit for review' }}
                </x-ui.button>
            @endif
        </div>
    </div>

    @if ($checklist !== [])
        <x-ui.alert tone="danger" class="mt-4">
            <p class="font-semibold">Fix these before publishing:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($checklist as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($saveState === 'error')
        <x-ui.alert tone="danger" class="mt-4">
            The last autosave failed. Check the logs, then edit a field to retry.
        </x-ui.alert>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.55fr_1fr]">
        <div class="space-y-6">
            <section class="card p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold">Steps</h2>
                        <p class="text-sm text-muted">Drag to reorder. The first Step is the entry point.</p>
                    </div>
                    <x-ui.button type="button" wire:click="addStep" variant="secondary" class="w-auto">
                        Add Step
                    </x-ui.button>
                </div>

                <ul class="mt-4 space-y-2" wire:sort="reorderSteps">
                    @foreach ($steps as $index => $step)
                        <li
                            wire:key="{{ $step['key'] }}"
                            wire:sort:item="{{ $step['key'] }}"
                            @class(['flex items-center gap-3 rounded-control border p-3', 'border-brand-600 bg-brand-50' => $index === $selectedStepIndex, 'border-edge bg-canvas' => $index !== $selectedStepIndex])
                        >
                            <span wire:sort:handle class="cursor-grab text-subtle" aria-label="Drag to reorder">
                                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                            </span>

                            <button type="button" wire:click="selectStep({{ $index }})" class="min-w-0 flex-1 text-left">
                                <span class="block truncate text-sm font-semibold">{{ $step['title'] }}</span>
                                <span class="block text-xs text-muted">
                                    {{ count($step['blocks']) }} {{ \Illuminate\Support\Str::plural('block', count($step['blocks'])) }}
                                    · {{ $step['est_minutes'] }} min
                                    @if ($step['is_free_preview'])
                                        · Free preview
                                    @endif
                                </span>
                            </button>

                            <button type="button" wire:click="removeStep({{ $index }})" wire:confirm="Delete this Step and its blocks?" class="icon-btn" aria-label="Delete Step">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" stroke-linecap="round"/></svg>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>

            @php($currentStep = $steps[$selectedStepIndex] ?? null)

            @if ($currentStep)
                <section class="card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold">Edit Step {{ $selectedStepIndex + 1 }}</h2>
                            <p class="text-sm text-muted">One Step should take about 5–10 minutes.</p>
                        </div>

                        <label class="inline-flex items-center gap-2 text-sm text-muted">
                            <input type="checkbox" wire:model.live="steps.{{ $selectedStepIndex }}.is_free_preview" class="size-4 rounded border-edge text-brand-fg focus:ring-brand-600">
                            Free preview
                        </label>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_120px]">
                        <x-ui.field
                            name="step_title_{{ $selectedStepIndex }}"
                            label="Step title"
                            wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.title"
                            required
                        />

                        <x-ui.field
                            name="step_minutes_{{ $selectedStepIndex }}"
                            label="Minutes"
                            type="number"
                            wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.est_minutes"
                        />
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-base font-bold">Blocks</h3>

                        <div class="flex flex-wrap gap-2">
                            @foreach (BlockType::cases() as $type)
                                <button type="button" wire:click="addBlock('{{ $type->value }}')" class="chip hover:bg-brand-100">
                                    + {{ $type->label() }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if (empty($currentStep['blocks']))
                        <p class="mt-3 rounded-control bg-chip px-4 py-3 text-sm text-muted">
                            Add at least one block. Every Step must end with a required Checkpoint before publishing.
                        </p>
                    @else
                        <div class="mt-3 space-y-3" wire:sort="reorderBlocks">
                            @foreach ($currentStep['blocks'] as $blockIndex => $block)
                                @php($blockId = $block['id'] ?? 'block-'.$blockIndex)
                                <article wire:key="{{ $blockId }}" wire:sort:item="{{ $blockId }}" class="rounded-control border border-line bg-canvas p-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2">
                                            <span wire:sort:handle class="cursor-grab text-subtle" aria-label="Drag to reorder">
                                                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg>
                                            </span>
                                            <span class="text-xs font-bold uppercase tracking-wide text-brand-fg">{{ $block['type'] }}</span>
                                        </div>

                                        <button type="button" wire:click="removeBlock({{ $blockIndex }})" wire:confirm="Delete this block?" class="icon-btn" aria-label="Delete block">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" stroke-linecap="round"/></svg>
                                        </button>
                                    </div>

                                    @switch($block['type'])
                                        @case('text')
                                            <x-ui.textarea
                                                name="block_text_{{ $blockIndex }}"
                                                label="Markdown"
                                                wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.markdown"
                                                rows="5"
                                                help="Basic Markdown. Raw HTML is stripped."
                                            />
                                            @break

                                        @case('image')
                                            <div class="mt-3 space-y-3">
                                                @if (empty($block['data']['path']))
                                                    <div class="rounded-control border border-dashed border-amber-soft bg-amber-soft/50 px-4 py-3">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <x-ui.badge tone="ai">Image needed</x-ui.badge>
                                                            <span class="text-xs font-medium text-amber-ink">Upload the image for this Step.</span>
                                                        </div>
                                                        @if (! empty($block['data']['suggestion']))
                                                            <p class="mt-2 text-sm text-amber-ink">{{ $block['data']['suggestion'] }}</p>
                                                        @endif
                                                    </div>
                                                @else
                                                    <x-block.image :data="$block['data']" />
                                                    <button
                                                        type="button"
                                                        wire:click="removeBlockImage({{ $blockIndex }})"
                                                        wire:confirm="Remove this image from the block?"
                                                        class="text-sm font-medium text-danger-ink hover:underline"
                                                    >
                                                        Remove image
                                                    </button>
                                                @endif

                                                <div>
                                                    <label for="block_image_{{ $blockIndex }}" class="block text-sm font-medium text-fg">
                                                        {{ empty($block['data']['path']) ? 'Upload image' : 'Replace image' }}
                                                    </label>
                                                    <input
                                                        id="block_image_{{ $blockIndex }}"
                                                        type="file"
                                                        wire:model="blockUploads.{{ $blockId }}"
                                                        accept="image/jpeg,image/png,image/webp"
                                                        class="mt-1.5 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg"
                                                    >
                                                    <p class="mt-1.5 text-xs text-muted">PNG, JPG or WebP, up to 30 MB.</p>
                                                    @error('blockUploads.'.$blockId)
                                                        <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                                                    @enderror
                                                </div>

                                                <x-ui.field
                                                    name="block_suggestion_{{ $blockIndex }}"
                                                    label="Image suggestion (author only)"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.suggestion"
                                                    help="What should the image show? This is not shown to learners."
                                                />

                                                <x-ui.field
                                                    name="block_alt_{{ $blockIndex }}"
                                                    label="Alt text"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.alt"
                                                    help="Describe the image for screen readers."
                                                    required
                                                />

                                                <x-ui.field
                                                    name="block_caption_{{ $blockIndex }}"
                                                    label="Caption"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.caption"
                                                    help="Shown under the image. For example: Do it like this."
                                                />
                                            </div>
                                            @break

                                        @case('video')
                                            <div class="mt-3 space-y-3">
                                                <x-ui.field
                                                    name="block_video_url_{{ $blockIndex }}"
                                                    label="YouTube or Vimeo URL"
                                                    type="url"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.url"
                                                    required
                                                />
                                                <x-ui.field
                                                    name="block_video_title_{{ $blockIndex }}"
                                                    label="Title"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.title"
                                                />
                                            </div>
                                            @break

                                        @case('code')
                                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                                <x-ui.field
                                                    name="block_language_{{ $blockIndex }}"
                                                    label="Language"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.language"
                                                    required
                                                />
                                                <x-ui.field
                                                    name="block_filename_{{ $blockIndex }}"
                                                    label="Filename"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.filename"
                                                />
                                                <div class="sm:col-span-2">
                                                    <x-ui.textarea
                                                        name="block_code_{{ $blockIndex }}"
                                                        label="Code"
                                                        wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.code"
                                                        rows="8"
                                                        required
                                                    />
                                                </div>
                                            </div>
                                            @break

                                        @case('callout')
                                            <div class="mt-3 space-y-3">
                                                <div>
                                                    <label for="callout_tone_{{ $blockIndex }}" class="block text-sm font-medium text-fg">Tone</label>
                                                    <select id="callout_tone_{{ $blockIndex }}" wire:model.live="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.tone" class="field mt-1.5">
                                                        @foreach (CalloutTone::cases() as $tone)
                                                            <option value="{{ $tone->value }}">{{ $tone->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <x-ui.textarea
                                                    name="block_callout_{{ $blockIndex }}"
                                                    label="Markdown"
                                                    wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.markdown"
                                                    rows="4"
                                                    required
                                                />
                                            </div>
                                            @break

                                        @case('checkpoint')
                                            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                                <div>
                                                    <label for="checkpoint_kind_{{ $blockIndex }}" class="block text-sm font-medium text-fg">Type</label>
                                                    <select id="checkpoint_kind_{{ $blockIndex }}" wire:model.live="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.kind" class="field mt-1.5">
                                                        @foreach (CheckpointKind::cases() as $kind)
                                                            <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <label class="mt-7 inline-flex items-center gap-2 text-sm text-muted">
                                                    <input type="checkbox" wire:model.live="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.required" class="size-4 rounded border-edge text-brand-fg focus:ring-brand-600">
                                                    Required
                                                </label>
                                                <div class="sm:col-span-2">
                                                    <x-ui.field
                                                        name="checkpoint_prompt_{{ $blockIndex }}"
                                                        label="Prompt"
                                                        wire:model.live.debounce.800ms="steps.{{ $selectedStepIndex }}.blocks.{{ $blockIndex }}.data.prompt"
                                                        required
                                                    />
                                                </div>
                                                @if (($block['data']['kind'] ?? '') === 'screenshot')
                                                    <p class="sm:col-span-2 text-xs text-muted">
                                                        The learner uploads one screenshot (PNG, JPG or WebP, up to 30 MB) before this Step can be completed. Only the learner and a superadmin can see it.
                                                    </p>
                                                @endif
                                            </div>
                                            @break
                                    @endswitch
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">Build details</h2>

                <div class="mt-4 space-y-4">
                    <x-ui.field name="title" label="Title" wire:model.live.debounce.800ms="title" required />

                    <x-ui.field
                        name="slug"
                        label="Slug"
                        wire:model.live.debounce.800ms="slug"
                        help="{{ $slugLocked ? 'The slug is locked after publishing.' : 'Used in the public URL.' }}"
                        :disabled="$slugLocked"
                    />

                    <x-ui.textarea name="summary" label="Summary" wire:model.live.debounce.800ms="summary" rows="3" required />

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="level" class="block text-sm font-medium text-fg">Level</label>
                            <select id="level" wire:model.live="level" class="field mt-1.5">
                                @foreach (Level::cases() as $option)
                                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                            <select id="topicId" wire:model.live="topicId" class="field mt-1.5">
                                @foreach ($this->topics as $topic)
                                    <option value="{{ $topic->id }}">{{ $topic->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="visibility" class="block text-sm font-medium text-fg">Visibility</label>
                        <select id="visibility" wire:model.live="visibility" class="field mt-1.5">
                            <option value="public">Public</option>
                            <option value="unlisted">Unlisted</option>
                            <option value="private">Private</option>
                        </select>
                    </div>

                    @if (auth()->user()->isSuperadmin())
                        <div>
                            <label for="access" class="block text-sm font-medium text-fg">Access</label>
                            <select id="access" wire:model.live="access" class="field mt-1.5">
                                <option value="pass">Pass</option>
                                <option value="free">Free</option>
                            </select>
                            <p class="mt-1.5 text-xs text-muted">Only a superadmin can make a Build free.</p>
                        </div>
                    @endif

                </div>
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Cover</h2>
                <p class="mt-1 text-sm text-muted">16:9 image on Cloudflare R2. A topic gradient is used when empty.</p>

                <div class="mt-3">
                    @if ($cover)
                        <img src="{{ $cover->temporaryUrl() }}" alt="New cover preview" class="aspect-video w-full rounded-card object-cover">
                    @elseif ($build->coverUrl())
                        <img src="{{ $build->coverUrl() }}" alt="{{ $title }}" class="aspect-video w-full rounded-card object-cover">
                    @else
                        <x-ui.cover :topic="$build->topic" :alt="$title" />
                    @endif
                </div>

                <input type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg">
                @error('cover')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </section>

            <section class="card p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="chip">AI-assisted</span>
                        <h2 class="mt-2 text-lg font-bold">Assist this Step</h2>
                    </div>
                    @if ($this->aiRemaining !== null)
                        <span class="text-xs text-muted">{{ $this->aiRemaining }} left today</span>
                    @endif
                </div>

                <p class="mt-1 text-sm text-muted">Generate blocks for the selected Step, or rewrite its existing blocks. You review before publishing.</p>

                <div class="mt-3 space-y-3">
                    <x-ui.textarea
                        name="aiInstruction"
                        label="Instruction"
                        wire:model="aiInstruction"
                        rows="2"
                        help="Optional. For example: simplify the code, add a warning callout, or make the checkpoint reflective."
                    />

                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" wire:model="suggestImages" class="mt-0.5 size-4 rounded border-edge text-brand-fg focus:ring-brand-600">
                        <span>
                            <span class="block font-semibold text-fg">Suggest images where they would help</span>
                            <span class="mt-0.5 block text-xs text-muted">Leaves image upload spaces for you. The AI never generates images.</span>
                        </span>
                    </label>

                    @if ($aiGenerationId && ! in_array($aiStatus, ['succeeded', 'failed'], true))
                        <div class="rounded-control bg-brand-50 px-4 py-3 text-sm text-brand-fg" role="status">
                            Drafting the selected Step…
                        </div>
                    @endif

                    @if ($aiError !== '')
                        <x-ui.alert tone="danger">{{ $aiError }}</x-ui.alert>
                    @endif

                    @error('ai') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror

                    <x-ui.button type="button" wire:click="assistSelectedStep" wire:loading.attr="disabled" wire:target="assistSelectedStep" variant="secondary" class="w-auto">
                        <span wire:loading.remove wire:target="assistSelectedStep">Generate / rewrite Step</span>
                        <span wire:loading wire:target="assistSelectedStep">Queuing…</span>
                    </x-ui.button>
                </div>

                @if ($aiGenerationId && ! in_array($aiStatus, ['succeeded', 'failed'], true))
                    <div wire:poll.2s="checkAiGeneration" aria-hidden="true"></div>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Publish checklist</h2>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li class="flex items-start gap-2"><span class="mt-1 size-1.5 rounded-full bg-brand-600"></span> Title, summary, level and topic</li>
                    <li class="flex items-start gap-2"><span class="mt-1 size-1.5 rounded-full bg-brand-600"></span> At least one Step</li>
                    <li class="flex items-start gap-2"><span class="mt-1 size-1.5 rounded-full bg-brand-600"></span> Every Step ends with a required Checkpoint</li>

                </ul>
            </section>

            <section class="card border border-danger-soft p-5">
                <h2 class="text-lg font-bold">Danger zone</h2>
                <p class="mt-1 text-sm text-muted">Deleting a Build soft-deletes it. Existing orders are not affected in later milestones.</p>
                <button type="button" wire:click="deleteBuild" wire:confirm="Delete this Build? This is logged and cannot be undone from the UI." class="mt-3 text-sm font-medium text-danger-ink hover:underline">
                    Delete Build
                </button>
            </section>
        </aside>
    </div>
</div>
