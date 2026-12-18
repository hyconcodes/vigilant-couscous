<?php

use App\Actions\Ai\QueueAiGeneration;
use App\Actions\Showcases\OpenShowcase;
use App\Actions\Showcases\PublishShowcase;
use App\Actions\Showcases\SaveShowcaseDraft;
use App\Actions\Showcases\UnpublishShowcase;
use App\Ai\ShowcaseWriteupContext;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\Visibility;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\Showcase;
use App\Support\Assets\AssetUrl;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public Build $build;

    public Showcase $showcase;

    public string $title = '';

    public string $summaryFinal = '';

    public string $challenges = '';

    public string $skillsText = '';

    public string $visibility = '';

    /** @var array<int, array{label: string, url: string}> */
    public array $evidenceLinks = [];

    /** @var list<string> */
    public array $screenshotPaths = [];

    /** @var array<int, mixed> */
    public array $newScreenshots = [];

    public string $status = 'draft';

    /** @var array<int, string> */
    public array $checklist = [];

    public ?int $aiGenerationId = null;

    public string $aiStatus = '';

    public string $aiError = '';

    public function mount(Build $build): void
    {
        abort_unless($build->isVisibleTo(auth()->user()), 404);

        $this->build = $build->load(['topic', 'owner']);

        if (! $build->isCompletedBy(auth()->user())) {
            session()->flash('status', 'Finish every Step in this Build to open the Showcase editor.');
            $this->redirect(route('learn.show', $build));

            return;
        }

        $showcase = app(OpenShowcase::class)->handle(auth()->user(), $build);
        Gate::authorize('update', $showcase);

        $this->showcase = $showcase;
        $this->title = $showcase->title;
        $this->summaryFinal = $showcase->summary_final ?? '';
        $this->challenges = $showcase->challenges ?? '';
        $this->skillsText = implode(', ', $showcase->skills ?? []);
        $this->visibility = $showcase->visibility?->value ?? '';
        $this->evidenceLinks = $showcase->evidence_links ?? [];
        $this->screenshotPaths = $showcase->screenshots ?? [];
        $this->status = $showcase->status->value;
    }

    public function addEvidenceLink(): void
    {
        if (count($this->evidenceLinks) >= 10) {
            return;
        }

        $this->evidenceLinks[] = ['label' => '', 'url' => ''];
    }

    public function removeEvidenceLink(int $index): void
    {
        unset($this->evidenceLinks[$index]);
        $this->evidenceLinks = array_values($this->evidenceLinks);
        $this->saveDraft();
    }

    public function updatedNewScreenshots(): void
    {
        $this->validate([
            'newScreenshots' => ['array', 'max:6'],
            'newScreenshots.*' => ['image', 'max:30720'],
        ]);

        foreach ($this->newScreenshots as $file) {
            if (! $file) {
                continue;
            }

            try {
                $path = $file->store('showcases/'.$this->showcase->id, 'r2');
            } catch (\Throwable) {
                $path = false;
            }

            if (! $path) {
                $this->addError('newScreenshots', 'Upload failed. Check the Cloudflare R2 configuration.');
                $this->dispatch('toast', type: 'error', message: 'Screenshot upload failed.');

                return;
            }

            if (count($this->screenshotPaths) >= 6) {
                Storage::disk('r2')->delete($path);

                break;
            }

            $this->screenshotPaths[] = $path;
        }

        $this->newScreenshots = [];
        $this->saveDraft();
    }

    public function removeScreenshot(int $index): void
    {
        $path = $this->screenshotPaths[$index] ?? null;

        if ($path) {
            try {
                Storage::disk('r2')->delete($path);
            } catch (\Throwable) {
                // A leftover file is harmless.
            }
        }

        unset($this->screenshotPaths[$index]);
        $this->screenshotPaths = array_values($this->screenshotPaths);
        $this->saveDraft();
    }

    public function saveDraft(): void
    {
        $this->validateShowcase();

        try {
            $this->showcase = app(SaveShowcaseDraft::class)->handle(
                $this->showcase,
                $this->data(),
                $this->skills(),
                $this->links(),
                $this->screenshotPaths,
            );

            $this->title = $this->showcase->title;
            $this->status = $this->showcase->status->value;
            $this->dispatch('toast', type: 'success', message: 'Draft saved.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Could not save the Showcase.');
        }
    }

    public function generateWriteup(QueueAiGeneration $queue, ShowcaseWriteupContext $context): void
    {
        Gate::authorize('update', $this->showcase);

        $this->saveDraft();

        $input = $context->for($this->showcase);
        $input['showcase_id'] = $this->showcase->id;

        try {
            $generation = $queue->handle(
                auth()->user(),
                AiGenerationKind::ShowcaseWriteup,
                $input,
                $this->showcase,
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $this->aiGenerationId = $generation->id;
        $this->aiStatus = $generation->status->value;
        $this->aiError = '';
    }

    public function checkWriteup(): void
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
            $this->aiError = $generation->error ?: 'The AI write-up failed. Try again.';

            return;
        }

        if ($generation->status !== AiGenerationStatus::Succeeded) {
            return;
        }

        $data = $generation->output['data'] ?? [];
        $this->showcase = $this->showcase->refresh();
        $this->summaryFinal = (string) ($data['summary'] ?? $this->showcase->summary_ai ?? $this->summaryFinal);
        $this->skillsText = implode(', ', $data['skills'] ?? $this->showcase->skills ?? []);
        $this->challenges = (string) ($data['challenges'] ?? $this->showcase->challenges ?? $this->challenges);

        $this->aiGenerationId = null;
        $this->aiStatus = '';
        $this->aiError = '';
        $this->saveDraft();
        $this->dispatch('toast', type: 'success', message: 'AI write-up ready. Edit it in your own voice before publishing.');
    }

    public function publish(): void
    {
        $this->validateShowcase();

        if ($this->visibility === '') {
            $this->addError('visibility', 'Choose who can see this Showcase.');

            return;
        }

        try {
            $this->showcase = app(SaveShowcaseDraft::class)->handle(
                $this->showcase,
                $this->data(),
                $this->skills(),
                $this->links(),
                $this->screenshotPaths,
            );

            $this->showcase = app(PublishShowcase::class)->handle($this->showcase);
        } catch (ValidationException $exception) {
            $this->checklist = $exception->errors()['publish'] ?? [];
            $this->addError('publish', collect($exception->errors())->flatten()->first() ?? 'Fix the checklist before publishing.');

            return;
        } catch (\Throwable $exception) {
            report($exception);
            $this->dispatch('toast', type: 'error', message: 'Could not publish the Showcase.');

            return;
        }

        $this->status = $this->showcase->status->value;
        $this->checklist = [];
        $this->dispatch('toast', type: 'success', message: 'Showcase published.');
        $this->redirect(route('portfolio.showcase', [
            'user' => auth()->user()->username,
            'showcase' => $this->showcase,
        ]), navigate: true);
    }

    public function unpublish(UnpublishShowcase $unpublish): void
    {
        Gate::authorize('update', $this->showcase);

        $this->showcase = $unpublish->handle($this->showcase);
        $this->status = $this->showcase->status->value;
        $this->dispatch('toast', type: 'success', message: 'Showcase unpublished.');
    }

    /**
     * @return array{title: string, summary_final: string, challenges: string, visibility: string|null}
     */
    private function data(): array
    {
        return [
            'title' => $this->title,
            'summary_final' => $this->summaryFinal,
            'challenges' => $this->challenges,
            'visibility' => $this->visibility !== '' ? $this->visibility : null,
        ];
    }

    /**
     * @return list<string>
     */
    private function skills(): array
    {
        $skills = array_map('trim', explode(',', $this->skillsText));

        return array_slice(array_values(array_unique(array_filter($skills))), 0, 12);
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private function links(): array
    {
        return collect($this->evidenceLinks)
            ->filter(fn (array $link): bool => trim((string) ($link['url'] ?? '')) !== '')
            ->map(fn (array $link): array => [
                'label' => trim((string) ($link['label'] ?? '')) ?: (string) $link['url'],
                'url' => trim((string) $link['url']),
            ])
            ->values()
            ->all();
    }

    private function validateShowcase(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'summaryFinal' => ['nullable', 'string', 'max:10000'],
            'challenges' => ['nullable', 'string', 'max:20000'],
            'skillsText' => ['nullable', 'string', 'max:500'],
            'visibility' => ['nullable', Rule::in(Visibility::values())],
            'evidenceLinks' => ['array', 'max:10'],
            'evidenceLinks.*.label' => ['nullable', 'string', 'max:80'],
            'evidenceLinks.*.url' => ['nullable', 'url', 'max:500'],
        ]);
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-8 md:px-6 md:py-12">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('builds.show', $build) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">
                    {{ $build->title }}
                </a>
                <span class="text-subtle">/</span>
                <span class="chip">Showcase</span>
                <x-ui.badge :tone="$status === 'published' ? 'free' : 'locked'">{{ ucfirst($status) }}</x-ui.badge>
            </div>
            <h1 class="mt-1 text-2xl font-bold tracking-[-0.01em]">Your Showcase</h1>
            <p class="mt-1 text-sm text-muted">Learner-documented. You write every word; evidence is yours.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($status === 'published')
                <x-ui.button href="{{ route('portfolio.showcase', ['user' => auth()->user()->username, 'showcase' => $showcase]) }}" wire:navigate variant="secondary" class="w-auto">
                    View public page
                </x-ui.button>
                <x-ui.button type="button" wire:click="unpublish" variant="secondary" class="w-auto">Unpublish</x-ui.button>
            @else
                <x-ui.button type="button" wire:click="publish" class="w-auto">Publish Showcase</x-ui.button>
            @endif
        </div>
    </div>

    @if ($checklist !== [])
        <x-ui.alert tone="danger" class="mt-4">
            <p class="font-semibold">Fix these before publishing:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                @foreach ($checklist as $item) <li>{{ $item }}</li> @endforeach
            </ul>
        </x-ui.alert>
    @endif

    @if ($showcase->summary_ai)
        <x-ui.alert tone="info" class="mt-4">
            <p class="font-semibold">AI-assisted write-up</p>
            <p class="mt-1 text-sm">A draft was generated from your own Checkpoint responses. Edit it until it sounds like you.</p>
        </x-ui.alert>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-[1.55fr_1fr]">
        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">What did you build?</h2>

                <div class="mt-4 space-y-4">
                    <x-ui.field name="title" label="Showcase title" wire:model="title" required />
                    <x-ui.textarea
                        name="summaryFinal"
                        label="Summary"
                        wire:model="summaryFinal"
                        rows="5"
                        required
                        help="Plain language. What does it do, and what are you proud of?"
                    />

                    <div>
                        <label for="skillsText" class="block text-sm font-medium text-fg">Skills practiced</label>
                        <input id="skillsText" type="text" wire:model="skillsText" class="field mt-1.5" placeholder="HTML, CSS, JavaScript, API">
                        <p class="mt-1.5 text-xs text-muted">Comma-separated, up to 12.</p>
                        @error('skillsText') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                    </div>

                    <x-ui.textarea
                        name="challenges"
                        label="Challenges and how you solved them"
                        wire:model="challenges"
                        rows="5"
                        help="Markdown. Raw HTML is stripped."
                    />
                </div>
            </section>

            <section class="card p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold">Evidence links</h2>
                        <p class="text-sm text-muted">Repository, live demo, design file or a public build log.</p>
                    </div>
                    <x-ui.button type="button" wire:click="addEvidenceLink" variant="secondary" class="w-auto">Add link</x-ui.button>
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($evidenceLinks as $index => $link)
                        <div class="grid gap-2 rounded-control border border-line bg-canvas p-3 sm:grid-cols-[1fr_1.6fr_auto]" wire:key="evidence-{{ $index }}">
                            <input type="text" wire:model="evidenceLinks.{{ $index }}.label" class="field" placeholder="Label (optional)">
                            <input type="url" wire:model="evidenceLinks.{{ $index }}.url" class="field" placeholder="https://…">
                            <button type="button" wire:click="removeEvidenceLink({{ $index }})" class="icon-btn self-center" aria-label="Remove link">×</button>
                        </div>
                        @error('evidenceLinks.'.$index.'.url') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                    @empty
                        <p class="rounded-control bg-chip px-4 py-3 text-sm text-muted">No evidence links yet.</p>
                    @endforelse
                </div>
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Screenshots</h2>
                <p class="text-sm text-muted">Up to 6 images, 30 MB each. Stored on Cloudflare R2.</p>

                @if ($screenshotPaths !== [])
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($screenshotPaths as $index => $path)
                            <div class="overflow-hidden rounded-control border border-line" wire:key="shot-{{ $path }}">
                                <img src="{{ AssetUrl::url($path) }}" alt="Showcase screenshot {{ $index + 1 }}" class="aspect-video w-full object-cover">
                                <div class="flex justify-end p-2">
                                    <button type="button" wire:click="removeScreenshot({{ $index }})" class="text-sm font-medium text-danger-ink hover:underline">Remove</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <input type="file" wire:model="newScreenshots" multiple accept="image/jpeg,image/png,image/webp" class="mt-4 block w-full text-sm text-muted file:mr-3 file:rounded-control file:border-0 file:bg-chip file:px-3 file:py-2 file:text-sm file:font-medium file:text-fg">
                @error('newScreenshots') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                @error('newScreenshots.*') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card p-5">
                <h2 class="text-lg font-bold">Who can see it?</h2>
                <p class="mt-1 text-sm text-muted">Choose explicitly before publishing.</p>

                <div class="mt-4 space-y-2">
                    @foreach (Visibility::cases() as $option)
                        <label @class(['flex cursor-pointer gap-3 rounded-control border p-3', 'border-brand-fg bg-brand-50' => $visibility === $option->value, 'border-edge bg-canvas' => $visibility !== $option->value])>
                            <input type="radio" wire:model.live="visibility" value="{{ $option->value }}" class="mt-1 size-4 text-brand-600 focus:ring-brand-600">
                            <span>
                                <span class="block text-sm font-semibold">{{ $option->label() }}</span>
                                <span class="block text-xs text-muted">
                                    {{ match ($option) {
                                        Visibility::Public => 'Anyone can see it on your Portfolio.',
                                        Visibility::Unlisted => 'Only people with the link can see it.',
                                        Visibility::Private => 'Only you can see it.',
                                    } }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('visibility') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            </section>

            <section class="card p-5">
                <span class="chip">AI-assisted</span>
                <h2 class="mt-2 text-lg font-bold">Draft the write-up</h2>
                <p class="mt-1 text-sm text-muted">
                    Uses only your own Checkpoint answers, Step titles and evidence links. It replaces the fields below with an editable draft.
                </p>

                <div class="mt-3 space-y-3">
                    @if ($aiGenerationId && ! in_array($aiStatus, ['succeeded', 'failed'], true))
                        <div class="rounded-control bg-brand-50 px-4 py-3 text-sm text-brand-fg" role="status">
                            Drafting your Showcase…
                        </div>
                    @endif

                    @if ($aiError !== '')
                        <x-ui.alert tone="danger">{{ $aiError }}</x-ui.alert>
                    @endif

                    @error('ai') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror

                    <x-ui.button type="button" wire:click="generateWriteup" wire:loading.attr="disabled" wire:target="generateWriteup" variant="secondary" class="w-auto">
                        <span wire:loading.remove wire:target="generateWriteup">Generate AI write-up</span>
                        <span wire:loading wire:target="generateWriteup">Queuing…</span>
                    </x-ui.button>
                </div>

                @if ($aiGenerationId && ! in_array($aiStatus, ['succeeded', 'failed'], true))
                    <div wire:poll.2s="checkWriteup" aria-hidden="true"></div>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Publish checklist</h2>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li>Every Build Step is complete</li>
                    <li>A title and summary</li>
                    <li>An explicit visibility choice</li>
                </ul>
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">About this Build</h2>
                <div class="mt-3 flex gap-3">
                    <div class="w-20 shrink-0">
                        <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" />
                    </div>
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $build->title }}</p>
                        <p class="text-xs text-muted">{{ $build->topic?->name }} · {{ $build->level->label() }}</p>
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap gap-2">
                <x-ui.button type="button" wire:click="saveDraft" variant="secondary" class="w-auto">Save draft</x-ui.button>
            </div>
        </aside>
    </div>
</div>
