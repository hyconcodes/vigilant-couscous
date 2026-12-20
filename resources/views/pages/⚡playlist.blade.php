<?php

use App\Models\Build;
use App\Models\PersonalPlaylist;
use App\Models\Step;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public PersonalPlaylist $personalPlaylist;

    public function mount(PersonalPlaylist $personalPlaylist): void
    {
        abort_unless($personalPlaylist->user_id === auth()->id(), 404);

        $this->personalPlaylist = $personalPlaylist->load(['builds.topic', 'builds.steps']);
    }

    /**
     * @return list<array{build: Build, next: Step|null, completed: int, total: int, percent: int}>
     */
    #[Computed]
    public function items(): array
    {
        $user = auth()->user();

        return $this->personalPlaylist->builds
            ->map(function (Build $build) use ($user): array {
                $completed = count($build->completedStepIdsFor($user));
                $total = $build->steps->count();

                return [
                    'build' => $build,
                    'next' => $build->nextIncompleteStepFor($user),
                    'completed' => $completed,
                    'total' => $total,
                    'percent' => $total > 0 ? (int) round($completed / $total * 100) : 0,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{builds: int, steps_done: int, steps_total: int, percent: int}
     */
    #[Computed]
    public function summary(): array
    {
        $items = $this->items;

        $stepsDone = (int) array_sum(array_column($items, 'completed'));
        $stepsTotal = (int) array_sum(array_column($items, 'total'));

        return [
            'builds' => count($items),
            'steps_done' => $stepsDone,
            'steps_total' => $stepsTotal,
            'percent' => $stepsTotal > 0 ? (int) round($stepsDone / $stepsTotal * 100) : 0,
        ];
    }

    public function remove(int $buildId): void
    {
        $this->personalPlaylist->items()->where('build_id', $buildId)->delete();
        $this->personalPlaylist->load(['builds.topic', 'builds.steps']);

        unset($this->items, $this->summary);

        $this->dispatch('toast', type: 'success', message: 'Removed from this playlist.');
    }

    public function destroy(): void
    {
        $this->personalPlaylist->delete();

        $this->redirect(route('me'), navigate: true);
    }
};
?>

@php($summary = $this->summary)

<div class="mx-auto max-w-[860px] px-4 py-6 md:px-6 md:py-10">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0 space-y-2">
            <a href="{{ route('me') }}" wire:navigate class="block text-sm font-medium text-brand-fg hover:underline">Back to dashboard</a>
            <span class="chip">Personal playlist</span>
            <h1 class="break-words text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">{{ $personalPlaylist->title }}</h1>
            <p class="text-muted">A private collection of Builds. Only you can see it.</p>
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

    <div class="mt-6 grid grid-cols-3 gap-3">
        <div class="card px-4 py-3">
            <p class="text-2xl font-bold leading-none tabular-nums">{{ $summary['builds'] }}</p>
            <p class="mt-1 text-xs font-medium text-muted">Builds</p>
        </div>
        <div class="card px-4 py-3">
            <p class="text-2xl font-bold leading-none tabular-nums">{{ $summary['steps_done'] }}</p>
            <p class="mt-1 text-xs font-medium text-muted">Steps done</p>
        </div>
        <div class="card px-4 py-3">
            <p class="text-2xl font-bold leading-none tabular-nums">{{ $summary['percent'] }}%</p>
            <p class="mt-1 text-xs font-medium text-muted">Progress</p>
        </div>
    </div>

    <div class="mt-8 flex flex-wrap items-end justify-between gap-2">
        <div>
            <h2 class="text-xl font-bold">Builds in this playlist</h2>
            <p class="text-sm text-muted">Pick up where you left off.</p>
        </div>
        <span class="chip">{{ $summary['builds'] }} {{ \Illuminate\Support\Str::plural('Build', $summary['builds']) }}</span>
    </div>

    @if ($this->items === [])
        <div class="card mt-4 p-5">
            <p class="rounded-control bg-chip px-4 py-3 text-sm text-muted">
                Nothing here yet. Open any Build and use <span class="font-medium text-fg">Save</span> to add it.
            </p>
            <div class="mt-4">
                <x-ui.button href="{{ route('explore') }}" wire:navigate variant="secondary" class="w-full md:w-full">
                    Explore Builds
                </x-ui.button>
            </div>
        </div>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($this->items as $item)
                @php($build = $item['build'])

                <article class="card relative isolate overflow-hidden" wire:key="playlist-build-{{ $build->id }}">
                    <x-ui.cover :path="$build->cover_path" :topic="$build->topic" :alt="''" :label="false" fill />
                    <div class="absolute inset-0 bg-gradient-to-r from-canvas/95 via-canvas/85 to-canvas/60"></div>

                    <div class="relative p-4">
                        <div class="flex items-start gap-3">
                            <span class="grid size-14 shrink-0 place-items-center rounded-control bg-brand-600 text-white">
                                <x-ui.topic-icon :topic="$build->topic" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    @if ($item['total'] > 0 && $item['completed'] >= $item['total'])
                                        <span class="badge badge-free">Completed</span>
                                    @else
                                        <span class="text-xs font-semibold text-brand-fg">In progress</span>
                                    @endif
                                    <span class="text-xs font-medium text-muted">{{ $item['completed'] }} of {{ $item['total'] }} Steps done</span>
                                </div>

                                <h3 class="mt-1 line-clamp-2 text-base font-semibold leading-snug">{{ $build->title }}</h3>

                                <p class="mt-1 line-clamp-1 text-sm text-muted">
                                    @if ($item['next'])
                                        Next: {{ $item['next']->title }}
                                    @else
                                        All Steps done.
                                    @endif
                                </p>

                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-pill bg-fg/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percent'] }}">
                                    <span class="block h-full rounded-pill bg-brand-500" style="width: {{ $item['percent'] }}%"></span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-col gap-2">
                            @if ($item['next'])
                                <x-ui.button
                                    :href="route('learn.show', ['build' => $build, 'step' => $item['next']->position])"
                                    wire:navigate
                                    :variant="$loop->first ? 'primary' : 'secondary'"
                                    class="w-full md:w-full"
                                >
                                    @if ($loop->first)
                                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z" /></svg>
                                    @endif
                                    Continue
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('builds.show', $build) }}" wire:navigate variant="secondary" class="w-full md:w-full">
                                    Review Build
                                </x-ui.button>
                            @endif

                            <button
                                type="button"
                                wire:click="remove({{ $build->id }})"
                                wire:confirm="Remove this Build from the playlist?"
                                class="self-center text-xs font-medium text-muted hover:text-danger-ink"
                            >
                                Remove from playlist
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
