<?php

use App\Actions\Discovery\RecommendPaths;
use App\Actions\Discovery\SaveQuizAttempt;
use App\Enums\Level;
use App\Models\Path;
use App\Models\Topic;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public int $step = 0;

    public string $goal = '';

    public string $level = 'beginner';

    /** @var array<int, int> */
    public array $topics = [];

    public string $weeklyTime = '';

    public string $device = '';

    public string $statedGoal = '';

    public bool $showStatedGoal = false;

    public bool $completed = false;

    /** @var list<int> */
    public array $recommendationIds = [];

    public function mount(): void
    {
        $this->level = Level::Beginner->value;
        $this->statedGoal = (string) session('pending_goal', '');
        $this->showStatedGoal = $this->statedGoal !== '';
    }

    #[Computed]
    public function topicOptions()
    {
        return Topic::query()->orderBy('position')->get();
    }

    #[Computed]
    public function recommendedPaths()
    {
        return Path::query()
            ->with('topic')
            ->whereIn('id', $this->recommendationIds)
            ->get()
            ->sortBy(fn (Path $path): int => array_search($path->id, $this->recommendationIds, true) ?: 0)
            ->values();
    }

    public function next(): void
    {
        $this->validateStep();

        if ($this->step < 4) {
            $this->step++;
        }
    }

    public function back(): void
    {
        $this->step = max(0, $this->step - 1);
    }

    public function toggleTopic(int $topicId): void
    {
        if (in_array($topicId, $this->topics, true)) {
            $this->topics = array_values(array_diff($this->topics, [$topicId]));
            $this->resetValidation('topics');

            return;
        }

        if (count($this->topics) >= 3) {
            $this->addError('topics', 'Pick up to three topics.');

            return;
        }

        $this->topics[] = $topicId;
        $this->resetValidation('topics');
    }

    public function skip(): void
    {
        session()->flash('status', 'You can take the onboarding quiz anytime from Settings.');
        $this->redirect(route('me'));
    }

    public function submit(): void
    {
        $this->validate([
            'statedGoal' => ['nullable', 'string', 'max:160'],
            'goal' => ['required', 'in:get_job,build_project,change_career,curious'],
            'level' => ['required', 'in:'.implode(',', Level::values())],
            'topics' => ['required', 'array', 'min:1', 'max:3'],
            'topics.*' => ['integer', 'exists:topics,id'],
            'weeklyTime' => ['required', 'in:1_2,3_5,6_plus'],
            'device' => ['required', 'in:phone,laptop,both'],
        ]);

        $answers = $this->answers();
        $recommendations = app(RecommendPaths::class)->handle($answers);
        $main = $recommendations->first();

        app(SaveQuizAttempt::class)->handle(auth()->user(), $answers, $main);

        session()->forget('pending_goal');

        $this->recommendationIds = $recommendations->pluck('id')->map(fn ($id) => (int) $id)->all();
        $this->completed = true;

        $this->dispatch(
            'toast',
            type: $main ? 'success' : 'warning',
            message: $main ? 'Your starting Path is ready.' : 'No Paths are published yet. Your quiz is saved.',
        );
    }

    public function retake(): void
    {
        $this->reset('goal', 'topics', 'weeklyTime', 'device', 'completed', 'recommendationIds');
        $this->level = Level::Beginner->value;
        $this->step = 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function answers(): array
    {
        return [
            'stated_goal' => trim($this->statedGoal) !== '' ? trim($this->statedGoal) : null,
            'goal' => $this->goal,
            'level' => $this->level,
            'topics' => $this->topics,
            'weekly_time' => $this->weeklyTime,
            'device' => $this->device,
        ];
    }

    private function validateStep(): void
    {
        match ($this->step) {
            0 => $this->validate(['goal' => ['required', 'in:get_job,build_project,change_career,curious']]),
            1 => $this->validate(['level' => ['required', 'in:'.implode(',', Level::values())]]),
            2 => $this->validate([
                'topics' => ['required', 'array', 'min:1', 'max:3'],
                'topics.*' => ['integer', 'exists:topics,id'],
            ]),
            3 => $this->validate(['weeklyTime' => ['required', 'in:1_2,3_5,6_plus']]),
            default => $this->validate(['device' => ['required', 'in:phone,laptop,both']]),
        };
    }
};
?>

<div class="mx-auto max-w-[720px] px-4 py-10 md:px-6 md:py-16">
    @if (! $completed)
        <div class="flex items-center justify-between gap-3">
            <span class="chip">Onboarding</span>
            <button type="button" wire:click="skip" class="text-sm font-medium text-muted hover:text-fg">
                Skip for now
            </button>
        </div>

        <div class="mt-5 flex gap-1" role="progressbar" aria-label="Quiz progress" aria-valuemin="1" aria-valuemax="5" aria-valuenow="{{ $step + 1 }}">
            @for ($i = 0; $i < 5; $i++)
                <span @class(['h-1.5 flex-1 rounded-pill', 'bg-brand-600' => $i <= $step, 'bg-chip' => $i > $step])></span>
            @endfor
        </div>

        <div class="card mt-6 p-5 md:p-7">
            @if ($showStatedGoal)
                <div class="mb-5 rounded-control border border-brand-100 bg-brand-50 p-4">
                    <label for="stated-goal" class="block text-sm font-semibold text-brand-fg">
                        Your goal from the homepage
                    </label>
                    <input
                        id="stated-goal"
                        type="text"
                        wire:model="statedGoal"
                        maxlength="160"
                        class="field mt-2 border-brand-100 bg-canvas"
                        @if ($errors->has('statedGoal')) aria-invalid="true" aria-describedby="stated-goal-error" @endif
                    >
                    <p class="mt-1.5 text-xs text-brand-fg/80">
                        Edit it if you like. It will be saved with your answers.
                    </p>
                    @error('statedGoal')
                        <p id="stated-goal-error" class="mt-1.5 text-xs font-medium text-danger-ink" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div wire:key="quiz-step-{{ $step }}">
            @if ($step === 0)
                <h1 class="text-2xl font-bold tracking-[-0.01em]">What do you want to do?</h1>
                <p class="mt-1 text-sm text-muted">We will use this to point you at a starting Path.</p>

                <div class="mt-5 grid gap-2">
                    @foreach (['get_job' => 'Get a tech job', 'build_project' => 'Build a real project', 'change_career' => 'Change careers', 'curious' => 'Just curious'] as $value => $label)
                        <label @class(['flex cursor-pointer items-center gap-3 rounded-control border p-4', 'border-brand-fg bg-brand-50' => $goal === $value, 'border-edge bg-canvas' => $goal !== $value])>
                            <input type="radio" wire:model.live="goal" value="{{ $value }}" class="size-4 text-brand-600 focus:ring-brand-600">
                            <span class="font-medium">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('goal') <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            @elseif ($step === 1)
                <h1 class="text-2xl font-bold tracking-[-0.01em]">Where are you starting?</h1>
                <p class="mt-1 text-sm text-muted">Honesty helps. You can change this later.</p>

                <div class="mt-5 grid gap-2">
                    @foreach (Level::cases() as $option)
                        <label @class(['flex cursor-pointer items-center gap-3 rounded-control border p-4', 'border-brand-fg bg-brand-50' => $level === $option->value, 'border-edge bg-canvas' => $level !== $option->value])>
                            <input type="radio" wire:model.live="level" value="{{ $option->value }}" class="size-4 text-brand-600 focus:ring-brand-600">
                            <span class="font-medium">{{ $option->quizLabel() }}</span>
                        </label>
                    @endforeach
                </div>
                @error('level') <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            @elseif ($step === 2)
                <h1 class="text-2xl font-bold tracking-[-0.01em]">What interests you?</h1>
                <p class="mt-1 text-sm text-muted">Pick up to three topics.</p>

                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach ($this->topicOptions as $topic)
                        @php($selected = in_array($topic->id, $topics, true))
                        <button
                            type="button"
                            wire:click="toggleTopic({{ $topic->id }})"
                            wire:key="quiz-topic-{{ $topic->id }}"
                            @class(['chip cursor-pointer', 'chip-on' => $selected])
                            aria-pressed="{{ $selected ? 'true' : 'false' }}"
                        >
                            {{ $topic->name }}
                        </button>
                    @endforeach
                </div>
                @error('topics') <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            @elseif ($step === 3)
                <h1 class="text-2xl font-bold tracking-[-0.01em]">How much time each week?</h1>
                <p class="mt-1 text-sm text-muted">Small, steady sessions beat one long weekend.</p>

                <div class="mt-5 grid gap-2">
                    @foreach (['1_2' => '1–2 hours', '3_5' => '3–5 hours', '6_plus' => '6+ hours'] as $value => $label)
                        <label @class(['flex cursor-pointer items-center gap-3 rounded-control border p-4', 'border-brand-fg bg-brand-50' => $weeklyTime === $value, 'border-edge bg-canvas' => $weeklyTime !== $value])>
                            <input type="radio" wire:model.live="weeklyTime" value="{{ $value }}" class="size-4 text-brand-600 focus:ring-brand-600">
                            <span class="font-medium">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('weeklyTime') <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            @else
                <h1 class="text-2xl font-bold tracking-[-0.01em]">What will you learn on?</h1>
                <p class="mt-1 text-sm text-muted">Praxcamp works on phones and laptops.</p>

                <div class="mt-5 grid gap-2">
                    @foreach (['phone' => 'Mostly my phone', 'laptop' => 'Mostly a laptop', 'both' => 'Both'] as $value => $label)
                        <label @class(['flex cursor-pointer items-center gap-3 rounded-control border p-4', 'border-brand-fg bg-brand-50' => $device === $value, 'border-edge bg-canvas' => $device !== $value])>
                            <input type="radio" wire:model.live="device" value="{{ $value }}" class="size-4 text-brand-600 focus:ring-brand-600">
                            <span class="font-medium">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('device') <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
            @endif
            </div>

            <div class="mt-6 flex items-center justify-between gap-3">
                @if ($step > 0)
                    <x-ui.button type="button" wire:click="back" variant="secondary" class="w-auto">Back</x-ui.button>
                @else
                    <span></span>
                @endif

                @if ($step < 4)
                    <x-ui.button type="button" wire:click="next" class="w-auto">Continue</x-ui.button>
                @else
                    <x-ui.button type="button" wire:click="submit" class="w-auto" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit">See my Path</span>
                        <span wire:loading wire:target="submit">Finding your Path…</span>
                    </x-ui.button>
                @endif
            </div>
        </div>
    @else
        <div class="space-y-2">
            <span class="chip">Your starting point</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Your Path is ready.</h1>
            <p class="max-w-2xl text-muted">Start with the main recommendation, or take a look at the alternatives.</p>
            <p class="text-sm font-medium text-brand-fg">Your Zero Path starts free. A pass unlocks the rest.</p>
        </div>

        @if ($this->recommendedPaths->isEmpty())
            <div class="card mt-6 p-8 text-center">
                <h2 class="text-lg font-bold">No Paths are published yet</h2>
                <p class="mt-1 text-sm text-muted">Your quiz is saved. Browse Explore, or try again later.</p>
                <div class="mt-4 flex justify-center gap-2">
                    <x-ui.button href="{{ route('explore') }}" wire:navigate variant="secondary" class="w-auto">Explore</x-ui.button>
                    <x-ui.button type="button" wire:click="retake" variant="secondary" class="w-auto">Retake</x-ui.button>
                </div>
            </div>
        @else
            <div class="mt-6 space-y-4">
                @foreach ($this->recommendedPaths as $index => $path)
                    <article @class(['card overflow-hidden', 'ring-2 ring-brand-600' => $index === 0]) wire:key="recommendation-{{ $path->id }}">
                        @if ($index === 0)
                            <div class="bg-brand-50 px-4 py-2 text-xs font-semibold text-brand-fg">Main recommendation</div>
                        @endif

                        <div class="grid gap-4 p-4 sm:grid-cols-[140px_1fr]">
                            <x-ui.cover :path="$path->cover_path" :topic="$path->topic" :alt="$path->title" class="sm:h-full" />

                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-bold">{{ $path->title }}</h2>
                                    @if ($path->isZeroPath())
                                        <x-ui.badge>Start here</x-ui.badge>
                                    @endif
                                    <x-ui.access-badge :item="$path" />
                                </div>
                                <p class="text-sm text-muted">{{ $path->summary }}</p>
                                <p class="text-xs text-muted">
                                    {{ $path->topic?->name }} · {{ $path->level->label() }} · {{ $path->totalMinutes() }} min
                                </p>
                                <x-ui.button href="{{ route('paths.show', $path) }}" wire:navigate variant="secondary" class="w-auto">
                                    View Path
                                </x-ui.button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button href="{{ route('me') }}" wire:navigate variant="secondary" class="w-auto">Go to my learning</x-ui.button>
                <button type="button" wire:click="retake" class="text-sm font-medium text-brand-fg hover:underline">Retake the quiz</button>
            </div>
        @endif
    @endif
</div>
