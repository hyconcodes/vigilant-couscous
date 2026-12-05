<?php

use App\Actions\Content\CreateBuild;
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
        Gate::authorize('create', \App\Models\Build::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'level' => ['required', Rule::in(Level::values())],
            'topicId' => ['required', 'integer', Rule::exists('topics', 'id')],
            'access' => ['required', Rule::in(AccessType::values())],
        ]);

        $build = app(CreateBuild::class)->handle(auth()->user(), [
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? '',
            'level' => $validated['level'],
            'topic_id' => $validated['topicId'],
            'access' => $validated['access'],
        ]);

        $this->redirect(route('studio.builds.edit', $build), navigate: true);
    }
};
?>

<div class="mx-auto max-w-[760px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Studio</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-tight">New Build</h1>
        <p class="text-muted">Start with the basics. You can add Steps and blocks in the builder.</p>
    </div>

    <form wire:submit="save" class="card mt-8 space-y-4 p-5 md:p-6">
        <x-ui.field name="title" label="Title" wire:model="title" help="What will the learner build?" required />

        <x-ui.textarea
            name="summary"
            label="Summary"
            wire:model="summary"
            rows="3"
            help="One or two lines shown on cards and the Build page."
        />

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

        <fieldset>
            <legend class="text-sm font-medium text-fg">Access</legend>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach (AccessType::cases() as $option)
                    <label @class(['flex cursor-pointer items-start gap-3 rounded-control border p-3', 'border-brand-600 bg-brand-50' => $access === $option->value, 'border-edge bg-canvas' => $access !== $option->value])>
                        <input type="radio" wire:model.live="access" value="{{ $option->value }}" class="mt-1 size-4 text-brand-fg focus:ring-brand-600">
                        <span>
                            <span class="block text-sm font-semibold">{{ $option->label() }}</span>
                            <span class="block text-xs text-muted">
                                {{ $option === AccessType::Free ? 'Anyone can start it.' : 'One-time purchase. Add prices in the builder.' }}
                            </span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('access')
                <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p>
            @enderror
        </fieldset>

        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Create and open builder</span>
            <span wire:loading wire:target="save">Creating…</span>
        </x-ui.button>
    </form>
</div>
