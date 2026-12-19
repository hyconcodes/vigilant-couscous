<?php

use App\Models\PersonalPlaylist;
use Livewire\Component;

new class extends Component
{
    public PersonalPlaylist $personalPlaylist;

    public function mount(PersonalPlaylist $personalPlaylist): void
    {
        abort_unless($personalPlaylist->user_id === auth()->id(), 404);

        $this->personalPlaylist = $personalPlaylist->load(['builds.topic', 'builds.steps']);
    }

    public function remove(int $buildId): void
    {
        $this->personalPlaylist->items()->where('build_id', $buildId)->delete();
        $this->personalPlaylist->load(['builds.topic', 'builds.steps']);

        $this->dispatch('toast', type: 'success', message: 'Removed from this playlist.');
    }

    public function destroy(): void
    {
        $this->personalPlaylist->delete();

        $this->redirect(route('me'), navigate: true);
    }
};
?>

<div class="mx-auto max-w-[1000px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0 space-y-2">
            <a href="{{ route('me') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Back to dashboard</a>
            <h1 class="truncate text-[28px] font-bold leading-tight">{{ $personalPlaylist->title }}</h1>
            <p class="text-sm text-muted">
                {{ $personalPlaylist->builds->count() }} {{ \Illuminate\Support\Str::plural('Build', $personalPlaylist->builds->count()) }}
                · only you can see this playlist
            </p>
        </div>

        <button
            type="button"
            wire:click="destroy"
            wire:confirm="Delete this playlist? The Builds themselves are not affected."
            class="shrink-0 text-sm font-medium text-danger-ink hover:underline"
        >
            Delete playlist
        </button>
    </div>

    @if ($personalPlaylist->builds->isEmpty())
        <div class="card mt-8 p-8 text-center text-sm text-muted">
            Nothing here yet. Open any Build and use <span class="font-medium text-fg">Save</span> to add it.
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($personalPlaylist->builds as $build)
                @php($nextStep = $build->nextIncompleteStepFor(auth()->user()))
                @php($completed = count($build->completedStepIdsFor(auth()->user())))
                @php($total = max(1, $build->steps->count()))

                <article class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center" wire:key="playlist-build-{{ $build->id }}">
                    <div class="w-full max-w-[160px] shrink-0 sm:w-32">
                        <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="$build->title" :label="false" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="truncate font-semibold">{{ $build->title }}</h2>
                        <p class="mt-0.5 truncate text-xs text-muted">{{ $build->topic?->name }}</p>

                        <div class="mt-2 flex items-center gap-3">
                            <div class="progress flex-1" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($completed / $total * 100) }}">
                                <span style="width: {{ round($completed / $total * 100) }}%"></span>
                            </div>
                            <span class="shrink-0 text-xs text-muted tabular-nums">{{ $completed }} / {{ $build->steps->count() }}</span>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2 sm:flex-col sm:items-end">
                        @if ($nextStep)
                            <x-ui.button href="{{ route('learn.show', ['build' => $build, 'step' => $nextStep->position]) }}" wire:navigate variant="secondary" class="w-full sm:w-auto">
                                Continue
                            </x-ui.button>
                        @else
                            <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-full sm:w-auto">
                                Review
                            </x-ui.button>
                        @endif

                        <button
                            type="button"
                            wire:click="remove({{ $build->id }})"
                            wire:confirm="Remove this Build from the playlist?"
                            class="text-xs font-medium text-muted hover:text-danger-ink"
                        >
                            Remove
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>