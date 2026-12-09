<?php

use App\Actions\Content\CreatePlaylist;
use App\Enums\AccessType;
use App\Enums\Level;
use App\Models\Playlist;
use App\Models\Topic;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $title = '';

    public string $summary = '';

    public string $description = '';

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
        Gate::authorize('create', Playlist::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'topicId' => ['nullable', 'integer', Rule::exists('topics', 'id')],
            'level' => ['required', Rule::in(Level::values())],
            'access' => ['required', Rule::in(AccessType::values())],
        ]);

        $playlist = app(CreatePlaylist::class)->handle(auth()->user(), [
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? '',
            'description' => $validated['description'] ?? null,
            'topic_id' => $validated['topicId'] ?: null,
            'level' => $validated['level'],
            'access' => $validated['access'],
        ]);

        $this->redirect(route('studio.playlists.edit', $playlist), navigate: true);
    }
};
?>

<div class="mx-auto max-w-[760px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Studio</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">New Playlist</h1>
        <p class="text-muted">Create the cover and details now. You will add published Builds and Courses next.</p>
    </div>

    <form wire:submit="save" class="card mt-8 space-y-4 p-5 md:p-6">
        <x-ui.field name="title" label="Title" wire:model="title" required />
        <x-ui.textarea name="summary" label="Summary" wire:model="summary" rows="3" />
        <x-ui.textarea name="description" label="Description" wire:model="description" rows="5" help="Markdown. Raw HTML is stripped." />

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
                <select id="topicId" wire:model="topicId" class="field mt-1.5">
                    <option value="0">No primary topic</option>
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
