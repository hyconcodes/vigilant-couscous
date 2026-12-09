<?php

use App\Models\Space;
use App\Models\Topic;
use App\Support\Content\Slug;
use App\Actions\Audit\RecordAuditEntry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $name = '';

    public string $description = '';

    public int $topicId = 0;

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function spaces()
    {
        return Space::query()
            ->with(['topic', 'creator'])
            ->withCount('threads')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function topics()
    {
        return Topic::query()->orderBy('position')->get();
    }

    public function create(RecordAuditEntry $audit): void
    {
        Gate::authorize('create', Space::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'topicId' => ['nullable', 'integer', Rule::exists('topics', 'id')],
        ]);

        $space = Space::query()->create([
            'name' => trim($validated['name']),
            'slug' => Slug::unique($validated['name'], 'spaces'),
            'description' => $validated['description'] !== '' ? trim($validated['description']) : null,
            'topic_id' => $validated['topicId'] ?: null,
            'created_by' => auth()->id(),
            'is_active' => true,
        ]);

        $audit->handle(auth()->user(), 'space.created', $space, ['name' => $space->name]);
        $this->reset('name', 'description', 'topicId');
        unset($this->spaces);
        $this->dispatch('toast', type: 'success', message: 'Space created.');
    }

    public function toggleActive(int $id, RecordAuditEntry $audit): void
    {
        Gate::authorize('update', Space::class);

        $space = Space::query()->findOrFail($id);
        $space->forceFill(['is_active' => ! $space->is_active])->save();

        $audit->handle(auth()->user(), 'space.toggled', $space, ['is_active' => $space->is_active]);
        unset($this->spaces);
        $this->dispatch('toast', type: 'success', message: $space->is_active ? 'Space reopened.' : 'Space closed.');
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Community spaces</h1>
            <p class="max-w-2xl text-muted">Create topic spaces and open or close them. Threads live inside a space.</p>
        </div>
        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    <form wire:submit="create" class="card mt-8 space-y-4 p-5 md:p-6">
        <h2 class="text-lg font-bold">New space</h2>
        <x-ui.field name="name" label="Name" wire:model="name" required />
        <x-ui.textarea name="description" label="Description" wire:model="description" rows="3" />
        <div>
            <label for="topicId" class="block text-sm font-medium text-fg">Topic</label>
            <select id="topicId" wire:model="topicId" class="field mt-1.5">
                <option value="0">No topic</option>
                @foreach ($this->topics as $topic)
                    <option value="{{ $topic->id }}">{{ $topic->name }}</option>
                @endforeach
            </select>
            @error('topicId') <p class="mt-1.5 text-xs font-medium text-danger-ink">{{ $message }}</p> @enderror
        </div>
        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="create" class="w-auto">Create space</x-ui.button>
    </form>

    <section class="mt-8">
        <h2 class="text-xl font-bold">Spaces</h2>

        @if ($this->spaces->isEmpty())
            <div class="card mt-4 p-6 text-sm text-muted">No spaces yet.</div>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($this->spaces as $space)
                    <article class="card flex flex-wrap items-center justify-between gap-3 p-4" wire:key="admin-space-{{ $space->id }}">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-bold">{{ $space->name }}</h3>
                                <x-ui.badge :tone="$space->is_active ? 'free' : 'locked'">{{ $space->is_active ? 'Open' : 'Closed' }}</x-ui.badge>
                                <span class="chip">{{ $space->threads_count }} {{ \Illuminate\Support\Str::plural('thread', $space->threads_count) }}</span>
                            </div>
                            <p class="mt-1 text-sm text-muted">{{ $space->description ?? 'No description.' }}</p>
                            <p class="mt-1 text-xs text-muted">{{ $space->topic?->name ?? 'General' }} · {{ $space->slug }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('community.space', $space) }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">View</a>
                            <button type="button" wire:click="toggleActive({{ $space->id }})" class="text-sm font-medium text-muted hover:text-fg">
                                {{ $space->is_active ? 'Close' : 'Reopen' }}
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
