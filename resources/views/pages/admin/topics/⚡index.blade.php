<?php

use App\Actions\Content\CreateTopic;
use App\Actions\Content\DeleteTopic;
use App\Actions\Content\UpdateTopic;
use App\Models\Topic;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $newName = '';

    public ?int $editingId = null;

    public string $editingName = '';

    public string $message = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Topic::class);
    }

    #[Computed]
    public function topics()
    {
        return Topic::query()
            ->withCount(['builds', 'courses'])
            ->orderBy('position')
            ->get();
    }

    public function create(): void
    {
        Gate::authorize('create', Topic::class);

        $validated = $this->validate([
            'newName' => ['required', 'string', 'max:80', Rule::unique('topics', 'name')],
        ]);

        app(CreateTopic::class)->handle(auth()->user(), $validated['newName']);

        $this->newName = '';
        $this->message = 'Topic created.';
        unset($this->topics);
    }

    public function edit(int $id): void
    {
        $topic = Topic::query()->findOrFail($id);

        $this->authorize('update', $topic);

        $this->editingId = $topic->id;
        $this->editingName = $topic->name;
        $this->message = '';
    }

    public function update(): void
    {
        if (! $this->editingId) {
            return;
        }

        $topic = Topic::query()->findOrFail($this->editingId);

        $this->authorize('update', $topic);

        $validated = $this->validate([
            'editingName' => ['required', 'string', 'max:80', Rule::unique('topics', 'name')->ignore($topic->id)],
        ]);

        app(UpdateTopic::class)->handle(auth()->user(), $topic, $validated['editingName']);

        $this->editingId = null;
        $this->editingName = '';
        $this->message = 'Topic updated.';
        unset($this->topics);
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->editingName = '';
        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        $topic = Topic::query()->findOrFail($id);

        $this->authorize('delete', $topic);

        app(DeleteTopic::class)->handle(auth()->user(), $topic);

        $this->message = 'Topic deleted.';
        unset($this->topics);
    }
};
?>

<div class="mx-auto max-w-[900px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Admin</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-tight">Topics</h1>
        <p class="text-muted">Topics group Builds and Courses. A topic cannot be deleted while content uses it.</p>
    </div>

    @if ($message !== '')
        <x-ui.alert tone="success" class="mt-6">{{ $message }}</x-ui.alert>
    @endif

    <form wire:submit="create" class="card mt-6 flex flex-col gap-3 p-5 sm:flex-row sm:items-end">
        <div class="flex-1">
            <x-ui.field name="newName" label="New topic" wire:model="newName" placeholder="e.g. Web development" required />
        </div>
        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="create">
            Add topic
        </x-ui.button>
    </form>

    <div class="mt-6 space-y-2">
        @foreach ($this->topics as $topic)
            <div class="card p-4" wire:key="topic-{{ $topic->id }}">
                @if ($editingId === $topic->id)
                    <form wire:submit="update" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="flex-1">
                            <x-ui.field name="editingName" label="Topic name" wire:model="editingName" required />
                        </div>
                        <div class="flex gap-2">
                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="update">Save</x-ui.button>
                            <x-ui.button type="button" variant="secondary" wire:click="cancel">Cancel</x-ui.button>
                        </div>
                    </form>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $topic->name }}</p>
                            <p class="text-xs text-muted">
                                /{{ $topic->slug }} · {{ $topic->builds_count }} {{ \Illuminate\Support\Str::plural('Build', $topic->builds_count) }} · {{ $topic->courses_count }} {{ \Illuminate\Support\Str::plural('Course', $topic->courses_count) }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="edit({{ $topic->id }})" class="text-sm font-medium text-brand-fg hover:underline">
                                Edit
                            </button>

                            @if ($topic->builds_count === 0 && $topic->courses_count === 0)
                                <button type="button" wire:click="delete({{ $topic->id }})" wire:confirm="Delete this topic?" class="text-sm font-medium text-danger-ink hover:underline">
                                    Delete
                                </button>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
