<?php

use App\Actions\Learning\PinBuild;
use App\Actions\Learning\SaveBuildToPlaylist;
use App\Models\Build;
use App\Models\PersonalPlaylist;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Build $build;

    public bool $pinned = false;

    public bool $open = false;

    public string $playlistId = '';

    public string $newTitle = '';

    public ?string $savedTo = null;

    public function mount(Build $build): void
    {
        $this->build = $build;

        $this->pinned = auth()->check()
            && auth()->user()->pinnedBuilds()->whereKey($build->id)->exists();
    }

    #[Computed]
    public function playlists()
    {
        if (! auth()->check()) {
            return collect();
        }

        return auth()->user()
            ->personalPlaylists()
            ->withCount('items')
            ->get();
    }

    public function togglePin(PinBuild $pin): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        try {
            $this->pinned = $pin->handle(auth()->user(), $this->build);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->dispatch('toast', type: 'warning', message: collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch(
            'toast',
            type: 'success',
            message: $this->pinned ? 'Pinned to your dashboard.' : 'Unpinned.',
        );
    }

    public function save(SaveBuildToPlaylist $save): void
    {
        if (! auth()->check()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $this->validate([
            'playlistId' => ['nullable', 'integer'],
            'newTitle' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $playlist = $save->handle(
                auth()->user(),
                $this->build,
                $this->playlistId === '' ? null : (int) $this->playlistId,
                $this->newTitle,
            );
        } catch (\Illuminate\Validation\ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }

        $this->savedTo = $playlist->title;
        $this->open = false;
        $this->playlistId = '';
        $this->newTitle = '';
        unset($this->playlists);

        $this->dispatch('toast', type: 'success', message: 'Saved to “'.$playlist->title.'”.');
    }
};
?>

<div class="relative">
    @auth
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                wire:click="togglePin"
                wire:loading.attr="disabled"
                wire:target="togglePin"
                aria-pressed="{{ $pinned ? 'true' : 'false' }}"
                class="inline-flex min-h-11 items-center gap-2 rounded-control border border-line bg-canvas px-3 text-sm font-semibold text-fg transition hover:bg-chip aria-pressed:border-brand-fg aria-pressed:text-brand-fg"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="{{ $pinned ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="M12 17v5M9 3h6l-1 6 4 4H6l4-4-1-6Z" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                {{ $pinned ? 'Pinned' : 'Pin' }}
            </button>

            <button
                type="button"
                wire:click="$set('open', true)"
                class="inline-flex min-h-11 items-center gap-2 rounded-control border border-line bg-canvas px-3 text-sm font-semibold text-fg transition hover:bg-chip"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" stroke-linecap="round"/>
                </svg>
                Save
            </button>

            @if ($savedTo)
                <span class="text-xs text-muted">Saved to {{ $savedTo }}</span>
            @endif
        </div>

        @error('pin')
            <p class="mt-2 text-xs font-medium text-danger-ink">{{ $message }}</p>
        @enderror

        @if ($open)
            <div class="mt-3 rounded-card border border-line bg-raised p-4 shadow-lift">
                <form wire:submit="save" class="space-y-3">
                    <fieldset>
                        <legend class="text-sm font-semibold">Add this Build to</legend>

                        <div class="mt-2 max-h-56 space-y-1 overflow-y-auto">
                            @forelse ($this->playlists as $playlist)
                                <label class="flex cursor-pointer items-center justify-between gap-3 rounded-control px-2 py-2 text-sm hover:bg-chip">
                                    <span class="flex min-w-0 items-center gap-2">
                                        <input type="radio" wire:model="playlistId" value="{{ $playlist->id }}" class="size-4 accent-brand-600">
                                        <span class="truncate">{{ $playlist->title }}</span>
                                    </span>
                                    <span class="shrink-0 text-xs text-muted tabular-nums">{{ $playlist->items_count }}</span>
                                </label>
                            @empty
                                <p class="px-2 py-1 text-sm text-muted">You have no playlists yet. Name one below.</p>
                            @endforelse

                            <label class="flex cursor-pointer items-center gap-2 rounded-control px-2 py-2 text-sm hover:bg-chip">
                                <input type="radio" wire:model="playlistId" value="" class="size-4 accent-brand-600">
                                <span class="font-medium">New playlist</span>
                            </label>
                        </div>
                    </fieldset>

                    @if ($playlistId === '')
                        <label class="block">
                            <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Playlist title</span>
                            <input type="text" wire:model="newTitle" maxlength="80" placeholder="e.g. Front-end warm-ups" class="field mt-1.5">
                        </label>
                        @error('newTitle')
                            <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                        @enderror
                    @endif

                    @error('playlistId')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save" class="w-auto">
                            <span wire:loading.remove wire:target="save">Save</span>
                            <span wire:loading wire:target="save">Saving…</span>
                        </x-ui.button>
                        <button type="button" wire:click="$set('open', false)" class="text-sm font-medium text-muted hover:text-fg">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        @endif
    @else
        <x-ui.button href="{{ route('login') }}" wire:navigate variant="secondary" class="w-auto">Log in to pin</x-ui.button>
    @endauth
</div>
