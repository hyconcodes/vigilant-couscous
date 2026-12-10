<?php

use App\Actions\Admin\ApproveContent;
use App\Actions\Admin\BanUser;
use App\Actions\Admin\DeclineContent;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /** @var array<string, string> */
    public array $notes = [];

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function pending()
    {
        return collect([Build::class, Course::class, Playlist::class, Path::class])
            ->flatMap(fn (string $modelClass) => $modelClass::query()
                ->where('status', BuildStatus::PendingReview)
                ->with(['owner', 'topic'])
                ->get()
                ->map(fn ($item): array => [
                    'key' => strtolower(class_basename($item)).'-'.$item->id,
                    'model' => $item,
                    'type' => class_basename($item),
                    'title' => $item->title,
                    'summary' => $item->summary,
                    'owner' => $item->owner,
                    'submitted_at' => $item->submitted_at,
                    'url' => match (true) {
                        $item instanceof Build => route('studio.builds.edit', $item->id),
                        $item instanceof Course => route('studio.courses.edit', $item->id),
                        $item instanceof Playlist => route('studio.playlists.edit', $item->id),
                        $item instanceof Path => route('studio.paths.edit', $item->id),
                    },
                ]))
            ->sortByDesc(fn (array $item) => $item['submitted_at']?->timestamp ?? 0)
            ->values();
    }

    public function approve(string $key, ApproveContent $approve): void
    {
        Gate::authorize('access-admin');

        $item = $this->pending->firstWhere('key', $key);

        abort_if(! $item, 404);

        $approve->handle($item['model'], auth()->user(), $this->notes[$key] ?? null);
        unset($this->pending, $this->notes[$key]);
        $this->dispatch('toast', type: 'success', message: 'Content approved and published.');
    }

    public function decline(string $key, DeclineContent $decline): void
    {
        Gate::authorize('access-admin');

        $item = $this->pending->firstWhere('key', $key);

        abort_if(! $item, 404);

        $note = trim((string) ($this->notes[$key] ?? ''));

        if ($note === '') {
            $this->addError('notes.'.$key, 'Add a short note so the mentor knows what to fix.');

            return;
        }

        $decline->handle($item['model'], auth()->user(), $note);
        unset($this->pending, $this->notes[$key]);
        $this->dispatch('toast', type: 'success', message: 'Content declined with a note.');
    }

    public function banOwner(string $key, BanUser $ban): void
    {
        Gate::authorize('access-admin');

        $item = $this->pending->firstWhere('key', $key);

        abort_if(! $item, 404);

        $ban->handle(
            $item['owner'],
            auth()->user(),
            trim((string) ($this->notes[$key] ?? '')) ?: 'Banned from content review.',
        );

        unset($this->pending);
        $this->dispatch('toast', type: 'success', message: 'Mentor account banned and content hidden.');
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Content review</h1>
            <p class="text-muted">Approve, decline with a note, or ban a mentor before content becomes public.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Back to Admin</a>
    </div>

    @if ($this->pending->isEmpty())
        <div class="card mt-8 p-8 text-center">
            <h2 class="text-lg font-bold">Nothing waiting for review</h2>
            <p class="mt-1 text-sm text-muted">New publisher content will appear here before it goes public.</p>
        </div>
    @else
        <div class="mt-8 space-y-4">
            @foreach ($this->pending as $item)
                <article class="card p-5" wire:key="review-{{ $item['key'] }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="chip">{{ $item['type'] }}</span>
                                <x-ui.badge tone="paid">Pending review</x-ui.badge>
                            </div>
                            <h2 class="mt-2 text-lg font-bold">{{ $item['title'] }}</h2>
                            <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $item['summary'] }}</p>
                            <p class="mt-2 text-xs text-muted">
                                By {{ $item['owner']?->name ?? 'Unknown' }}
                                @if ($item['submitted_at']) · submitted {{ $item['submitted_at']->format('j M Y, H:i') }} @endif
                            </p>
                        </div>
                        <a href="{{ $item['url'] }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Open editor</a>
                    </div>

                    <div class="mt-4">
                        <label for="note-{{ $item['key'] }}" class="block text-sm font-medium text-fg">Review note</label>
                        <textarea
                            id="note-{{ $item['key'] }}"
                            rows="2"
                            wire:model="notes.{{ $item['key'] }}"
                            class="field field-area mt-1.5"
                            placeholder="Tell the mentor what to fix, or leave a short approval note."
                        ></textarea>
                        @error('notes.'.$item['key']) <p class="mt-1 text-xs text-danger-ink">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <x-ui.button type="button" wire:click="approve('{{ $item['key'] }}')" wire:loading.attr="disabled" wire:target="approve" class="w-auto">
                            Approve and publish
                        </x-ui.button>
                        <x-ui.button type="button" wire:click="decline('{{ $item['key'] }}')" wire:loading.attr="disabled" wire:target="decline" variant="secondary" class="w-auto">
                            Decline with note
                        </x-ui.button>
                        <button
                            type="button"
                            wire:click="banOwner('{{ $item['key'] }}')"
                            wire:confirm="Ban this mentor account? Their published content will be hidden and pending content declined."
                            class="text-sm font-medium text-danger-ink hover:underline"
                        >
                            Ban mentor
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
