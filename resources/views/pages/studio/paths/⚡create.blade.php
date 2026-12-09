<?php

use App\Actions\Content\CreatePath;
use App\Enums\AccessType;
use App\Enums\Level;
use App\Models\Path;
use App\Models\Topic;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $title = '';

    public string $summary = '';

    public string $goal = '';

    public int $topicId = 0;

    public string $level = 'beginner';

    public string $access = 'free';

    #[Computed]
    public function topics()
    {
        return Topic::query()->orderBy('position')->get();
    }

    public function save(): void
    {
        Gate::authorize('create', Path::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:2000'],
            'goal' => ['required', 'string', 'max:500'],
            'topicId' => ['required', 'integer', Rule::exists('topics', 'id')],
            'level' => ['required', Rule::in(Level::values())],
            'access' => ['required', Rule::in(AccessType::values())],
        ]);

        $path = app(CreatePath::class)->handle(auth()->user(), [
            'title' => $validated['title'],
            'summary' => $validated['summary'],
            'goal' => $validated['goal'],
            'topic_id' => (int) $validated['topicId'],
            'level' => $validated['level'],
            'access' => $validated['access'],
        ]);

        $this->redirect(route('studio.paths.edit', $path), navigate: true);
    }
};
?>

<div class="mx-auto max-w-[760px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Studio</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">New Path</h1>
        <p class="text-muted">Describe where this Path leads, then order content into phases.</p>
    </div>

    <form wire:submit="save" class="card mt-8 space-y-4 p-5 md:p-6">
        <x-ui.field name="title" label="Title" wire:model="title" required />
        <x-ui.textarea name="summary" label="Summary" wire:model="summary" rows="3" required />
        <x-ui.textarea name="goal" label="Goal" wire:model="goal" rows="3" required help="What will the learner be able to do at the end?" />

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                <select id="topicId" wire:model="topicId" class="field mt-1.5">
                    <option value="0">Choose a topic</option>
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

        <fieldset>
            <legend class="text-sm font-medium text-fg">Access</legend>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach (AccessType::cases() as $option)
                    <label @class(['flex cursor-pointer items-center gap-2 rounded-control border p-3', 'border-brand-fg bg-brand-50' => $access === $option->value, 'border-edge bg-canvas' => $access !== $option->value])>
                        <input type="radio" wire:model.live="access" value="{{ $option->value }}" class="size-4 text-brand-600 focus:ring-brand-600">
                        <span class="text-sm font-semibold">{{ $option->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('access') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
        </fieldset>

        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save" class="w-auto">
            Create and open editor
        </x-ui.button>
    </form>
</div>
