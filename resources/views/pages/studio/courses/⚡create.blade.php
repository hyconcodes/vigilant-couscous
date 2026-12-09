<?php

use App\Actions\Content\CreateCourse;
use App\Enums\AccessType;
use App\Enums\Level;
use App\Models\Topic;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $title = '';

    public string $summary = '';

    public string $level = 'beginner';

    public int $topicId = 0;

    public string $access = 'free';

    public function mount(): void
    {
        Gate::authorize('access-studio');

        $this->topicId = (int) (Topic::query()->orderBy('position')->value('id') ?? 0);
    }

    #[Computed]
    public function topics()
    {
        return Topic::query()->orderBy('position')->get();
    }

    public function save(): void
    {
        Gate::authorize('create', \App\Models\Course::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'level' => ['required', Rule::in(Level::values())],
            'topicId' => ['required', 'integer', Rule::exists('topics', 'id')],
            'access' => ['required', Rule::in(AccessType::values())],
        ]);

        $course = app(CreateCourse::class)->handle(auth()->user(), [
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? '',
            'level' => $validated['level'],
            'topic_id' => $validated['topicId'],
            'access' => $validated['access'],
        ]);

        $this->redirect(route('studio.courses.edit', $course), navigate: true);
    }
};
?>

<div class="mx-auto max-w-[760px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Studio</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">New Course</h1>
        <p class="text-muted">Create the outline now. You will add published Builds in the editor.</p>
    </div>

    <form wire:submit="save" class="card mt-8 space-y-4 p-5 md:p-6">
        <x-ui.field name="title" label="Title" wire:model="title" required />
        <x-ui.textarea name="summary" label="Summary" wire:model="summary" rows="3" />

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="level" class="block text-sm font-medium text-fg">Level</label>
                <select id="level" wire:model="level" class="field mt-1.5">
                    @foreach (Level::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
                @error('level')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                <select id="topicId" wire:model="topicId" class="field mt-1.5">
                    @foreach ($this->topics as $topic)
                        <option value="{{ $topic->id }}">{{ $topic->name }}</option>
                    @endforeach
                </select>
                @error('topicId')
                    <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Create and open editor</span>
            <span wire:loading wire:target="save">Creating…</span>
        </x-ui.button>
    </form>
</div>
