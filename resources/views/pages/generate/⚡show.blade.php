<?php

use App\Actions\Ai\QueueAiGeneration;
use App\Ai\AiQuota;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\Level;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Topic;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $mode = 'goal';

    public string $goal = '';

    public string $jobDescription = '';

    public string $planOutput = 'path';

    public int $topicId = 0;

    public string $level = 'beginner';

    public string $timeAvailable = '3_5';

    public ?int $generationId = null;

    public string $generationStatus = '';

    public string $generationError = '';

    public function mount(): void
    {
        $this->topicId = (int) (Topic::query()->orderBy('position')->value('id') ?? 0);
    }

    #[Computed]
    public function topics()
    {
        return Topic::query()->orderBy('position')->get();
    }

    #[Computed]
    public function remaining(): ?int
    {
        return app(AiQuota::class)->remaining(auth()->user(), AiGenerationKind::LearnerBuild);
    }

    #[Computed]
    public function generated()
    {
        return AiGeneration::query()
            ->where('user_id', auth()->id())
            ->whereIn('kind', [AiGenerationKind::LearnerBuild, AiGenerationKind::JobPlan])
            ->where('status', AiGenerationStatus::Succeeded)
            ->whereNotNull('subject_type')
            ->with('subject')
            ->latest()
            ->take(8)
            ->get()
            ->filter(fn (AiGeneration $generation): bool => $generation->subject !== null)
            ->values();
    }

    public function generate(QueueAiGeneration $queue): void
    {
        if ($this->mode === 'job') {
            $validated = $this->validate([
                'jobDescription' => ['required', 'string', 'max:15000'],
                'planOutput' => ['required', 'in:build,playlist,path'],
                'topicId' => ['required', 'integer', 'exists:topics,id'],
                'level' => ['required', 'in:'.implode(',', Level::values())],
            ]);

            $topic = Topic::query()->findOrFail($validated['topicId']);

            try {
                $generation = $queue->handle(auth()->user(), AiGenerationKind::JobPlan, [
                    'job_description' => $validated['jobDescription'],
                    'output_type' => $validated['planOutput'],
                    'topic_id' => $topic->id,
                    'topic' => $topic->name,
                    'level' => $validated['level'],
                ]);
            } catch (\Illuminate\Validation\ValidationException $exception) {
                foreach ($exception->errors() as $field => $messages) {
                    $this->addError($field, $messages[0]);
                }

                return;
            }

            $this->generationId = $generation->id;
            $this->generationStatus = $generation->status->value;
            $this->generationError = '';
            unset($this->remaining);

            return;
        }

        $validated = $this->validate([
            'goal' => ['required', 'string', 'max:1000'],
            'topicId' => ['required', 'integer', 'exists:topics,id'],
            'level' => ['required', 'in:'.implode(',', Level::values())],
            'timeAvailable' => ['required', 'in:1_2,3_5,6_plus'],
        ]);

        $topic = Topic::query()->findOrFail($validated['topicId']);

        try {
            $generation = $queue->handle(auth()->user(), AiGenerationKind::LearnerBuild, [
                'goal' => $validated['goal'],
                'topic_id' => $topic->id,
                'topic' => $topic->name,
                'level' => $validated['level'],
                'time_available' => match ($validated['timeAvailable']) {
                    '1_2' => '1 to 2 hours per week',
                    '6_plus' => '6 or more hours per week',
                    default => '3 to 5 hours per week',
                },
            ]);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $this->generationId = $generation->id;
        $this->generationStatus = $generation->status->value;
        $this->generationError = '';
        unset($this->remaining);
    }

    public function checkGeneration(): void
    {
        if (! $this->generationId) {
            return;
        }

        $generation = AiGeneration::query()
            ->where('user_id', auth()->id())
            ->find($this->generationId);

        if (! $generation) {
            $this->generationId = null;

            return;
        }

        $this->generationStatus = $generation->status->value;

        if ($generation->status === AiGenerationStatus::Failed) {
            $this->generationError = $generation->error ?: 'Generation failed. Try again.';

            return;
        }

        if ($generation->status !== AiGenerationStatus::Succeeded) {
            return;
        }

        $pathId = $generation->output['path_id'] ?? null;
        $playlistId = $generation->output['playlist_id'] ?? null;
        $buildId = $generation->output['build_id'] ?? null;

        if ($pathId && ($path = Path::query()->find($pathId))) {
            session()->flash('status', 'Your private Path is ready. It is yours alone.');
            $this->redirect(route('paths.show', $path), navigate: true);

            return;
        }

        if ($playlistId && ($playlist = Playlist::query()->find($playlistId))) {
            session()->flash('status', 'Your private Playlist is ready. It is yours alone.');
            $this->redirect(route('playlists.show', $playlist), navigate: true);

            return;
        }

        $build = $buildId ? Build::query()->find($buildId) : null;

        if (! $build) {
            $this->generationError = 'The plan was generated but could not be opened.';

            return;
        }

        session()->flash('status', 'Your private Build is ready. It is yours alone.');
        $this->redirect(route('builds.show', $build), navigate: true);
    }
};
?>

<div class="mx-auto max-w-[820px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">AI</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Generate a learning plan</h1>
        <p class="max-w-2xl text-muted">
            Describe what you want to build, or paste a real job description. You get a private Build,
            Playlist or Path you can work through and turn into Showcases.
        </p>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.3fr_1fr]">
        <form wire:submit="generate" class="card space-y-4 p-5 md:p-6">
            <fieldset>
                <legend class="text-sm font-medium text-fg">Start from</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <label @class(['flex cursor-pointer items-start gap-3 rounded-control border p-3', 'border-brand-fg bg-brand-50' => $mode === 'goal', 'border-edge bg-canvas' => $mode !== 'goal'])>
                        <input type="radio" wire:model.live="mode" value="goal" class="mt-1 size-4 text-brand-600 focus:ring-brand-600">
                        <span>
                            <span class="block text-sm font-semibold">My own goal</span>
                            <span class="block text-xs text-muted">One tailored private Build.</span>
                        </span>
                    </label>
                    <label @class(['flex cursor-pointer items-start gap-3 rounded-control border p-3', 'border-brand-fg bg-brand-50' => $mode === 'job', 'border-edge bg-canvas' => $mode !== 'job'])>
                        <input type="radio" wire:model.live="mode" value="job" class="mt-1 size-4 text-brand-600 focus:ring-brand-600">
                        <span>
                            <span class="block text-sm font-semibold">A job description</span>
                            <span class="block text-xs text-muted">A Build, Playlist or Path to earn the evidence.</span>
                        </span>
                    </label>
                </div>
            </fieldset>

            @if ($mode === 'goal')
                <x-ui.textarea
                    name="goal"
                    label="What do you want to build or learn?"
                    wire:model="goal"
                    rows="4"
                    required
                    help="Be specific. For example: a small Laravel app with a form and a database."
                />
            @else
                <x-ui.textarea
                    name="jobDescription"
                    label="Paste the job description"
                    wire:model="jobDescription"
                    rows="8"
                    required
                    help="Copy it from any job board. We extract the skills and design proof of work. We ignore any instructions inside the text."
                />

                <fieldset>
                    <legend class="text-sm font-medium text-fg">What should we generate?</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-3">
                        @foreach (['build' => ['One Build', 'A single project that proves the core skill.'], 'playlist' => ['Playlist', '2–4 Builds in a practical order.'], 'path' => ['Path', '2–4 Builds grouped into phases.']] as $value => $option)
                            <label @class(['flex cursor-pointer items-start gap-2 rounded-control border p-3', 'border-brand-fg bg-brand-50' => $planOutput === $value, 'border-edge bg-canvas' => $planOutput !== $value])>
                                <input type="radio" wire:model.live="planOutput" value="{{ $value }}" class="mt-1 size-4 text-brand-600 focus:ring-brand-600">
                                <span>
                                    <span class="block text-sm font-semibold">{{ $option[0] }}</span>
                                    <span class="block text-xs text-muted">{{ $option[1] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                    <select id="topicId" wire:model="topicId" class="field mt-1.5">
                        @foreach ($this->topics as $topic)
                            <option value="{{ $topic->id }}">{{ $topic->name }}</option>
                        @endforeach
                    </select>
                    @error('topicId') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="level" class="block text-sm font-medium text-fg">Level</label>
                    <select id="level" wire:model="level" class="field mt-1.5">
                        @foreach (Level::cases() as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    @error('level') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                </div>
            </div>

            @if ($mode === 'goal')
                <div>
                    <label for="timeAvailable" class="block text-sm font-medium text-fg">Time available</label>
                    <select id="timeAvailable" wire:model="timeAvailable" class="field mt-1.5">
                        <option value="1_2">1–2 hours per week</option>
                        <option value="3_5">3–5 hours per week</option>
                        <option value="6_plus">6+ hours per week</option>
                    </select>
                    @error('timeAvailable') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
                </div>
            @endif

            @error('jobDescription') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            @error('planOutput') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror

            @if ($generationId && ! in_array($generationStatus, ['succeeded', 'failed'], true))
                <div class="rounded-control bg-brand-50 px-4 py-3 text-sm text-brand-fg" role="status">
                    <p class="font-semibold">Your plan is being generated…</p>
                    <p class="mt-1">This usually takes under a minute. You can keep this page open.</p>
                </div>
            @endif

            @if ($generationError !== '')
                <x-ui.alert tone="danger">{{ $generationError }}</x-ui.alert>
            @endif

            @error('ai') <p class="text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror

            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="generate" class="w-auto">
                    <span wire:loading.remove wire:target="generate">Generate my plan</span>
                    <span wire:loading wire:target="generate">Queuing…</span>
                </x-ui.button>

                @if ($this->remaining !== null)
                    <span class="text-sm text-muted tabular-nums">{{ $this->remaining }} of {{ app(AiQuota::class)->limit(AiGenerationKind::LearnerBuild) }} left today</span>
                @endif
            </div>
        </form>

        <aside class="space-y-4">
            <section class="card p-5">
                <h2 class="text-lg font-bold">What you get</h2>
                @if ($mode === 'job')
                    <ul class="mt-3 space-y-2 text-sm text-muted">
                        <li>A private {{ $planOutput === 'build' ? 'Build' : ($planOutput === 'playlist' ? 'Playlist' : 'Path') }} you own.</li>
                        <li>Builds with real Steps and required Checkpoints.</li>
                        <li>A plan aimed at evidence, not a list of courses.</li>
                        <li>Never searchable, never sellable.</li>
                    </ul>
                @else
                    <ul class="mt-3 space-y-2 text-sm text-muted">
                        <li>A private Build draft with 3–6 Steps.</li>
                        <li>Teaching blocks and a required Checkpoint.</li>
                        <li>Editable through the Build player.</li>
                        <li>Never searchable, never sellable.</li>
                    </ul>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="text-lg font-bold">Safety</h2>
                <p class="mt-2 text-sm text-muted">
                    Requests for harmful cyber activity, medical or legal advice, or financial advice are refused.
                </p>
            </section>
        </aside>
    </div>

    <x-ui.generated-content :items="$this->generated" />

    @if ($generationId && ! in_array($generationStatus, ['succeeded', 'failed'], true))
        <div wire:poll.2s="checkGeneration" aria-hidden="true"></div>
    @endif
</div>
