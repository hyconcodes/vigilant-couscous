<?php

use App\Actions\Admin\SuspendContent;
use App\Enums\BuildStatus;
use App\Support\Admin\ContentCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $type = 'all';

    #[Url]
    public string $status = 'all';

    public ?string $expanded = null;

    /** @var array<string, array{learner_count: int, total_steps: int, learners: \Illuminate\Support\Collection<int, array<string, mixed>>}> */
    private array $insightCache = [];

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->expanded = null;
    }

    public function updatedType(): void
    {
        $this->resetPage();
        $this->expanded = null;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
        $this->expanded = null;
    }

    #[Computed]
    public function content(): LengthAwarePaginator
    {
        $items = app(ContentCatalog::class)->items($this->type, $this->status, $this->search);
        $page = Paginator::resolveCurrentPage();
        $perPage = 15;

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    /**
     * @return array{learner_count: int, total_steps: int, learners: \Illuminate\Support\Collection<int, array<string, mixed>>}
     */
    public function insight(string $key, Model $content): array
    {
        return $this->insightCache[$key] ??= app(ContentCatalog::class)->insight($content);
    }

    public function toggleExpanded(string $key): void
    {
        $this->expanded = $this->expanded === $key ? null : $key;
    }

    public function toggleSuspended(string $key, SuspendContent $action): void
    {
        Gate::authorize('access-admin');

        $item = collect($this->content->items())->firstWhere('key', $key);

        abort_if($item === null, 404);

        $content = $item['model'];

        if ($content->status === BuildStatus::Suspended) {
            $action->restore($content, auth()->user());
            $message = 'Content restored and public again.';
        } else {
            $action->suspend($content, auth()->user());
            $message = 'Content suspended and hidden from learners.';
        }

        unset($this->content);
        $this->insightCache = [];
        $this->dispatch('toast', type: 'success', message: $message);
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Content</h1>
            <p class="max-w-2xl text-muted">
                Every Build, Course, Playlist and Path, who is learning it, and how far they have got.
            </p>
        </div>

        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    <div class="card mt-6 p-4 md:p-5">
        <div class="grid gap-3 md:grid-cols-3">
            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Search</span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Title, owner or topic"
                    class="field mt-1.5"
                >
            </label>

            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Type</span>
                <select wire:model.live="type" class="field mt-1.5">
                    <option value="all">All content</option>
                    <option value="build">Builds</option>
                    <option value="course">Courses</option>
                    <option value="playlist">Playlists</option>
                    <option value="path">Paths</option>
                </select>
            </label>

            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Status</span>
                <select wire:model.live="status" class="field mt-1.5">
                    <option value="all">Any status</option>
                    <option value="published">Published</option>
                    <option value="suspended">Suspended</option>
                    <option value="review">Pending review</option>
                    <option value="draft">Draft or unpublished</option>
                </select>
            </label>
        </div>
    </div>

    @if ($this->content->isEmpty())
        <div class="card mt-6 p-8 text-center">
            <h2 class="text-lg font-bold">No content matches these filters</h2>
            <p class="mt-1 text-sm text-muted">Try a different search, type or status.</p>
        </div>
    @else
        <div class="mt-6 space-y-4">
            @foreach ($this->content as $item)
                @php($insight = $this->insight($item['key'], $item['model']))

                <article class="card p-4 md:p-5" wire:key="content-{{ $item['key'] }}">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="chip">{{ $item['type_label'] }}</span>
                                <x-ui.status-badge :status="$item['status']" />
                                <x-ui.access-badge :item="$item['model']" />
                            </div>

                            <h2 class="mt-2 text-lg font-bold">{{ $item['title'] }}</h2>
                            <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $item['model']->summary }}</p>

                            <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                                <span>By {{ $item['owner']?->name ?? 'Unknown' }}</span>
                                <span>&middot;</span>
                                <span>{{ $item['topic']?->name ?? 'General' }}</span>
                                <span>&middot;</span>
                                <span>Updated {{ $item['updated_at']?->diffForHumans() ?? '—' }}</span>
                            </p>

                            <p class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                                <span class="badge badge-doc">{{ $insight['learner_count'] }} {{ \Illuminate\Support\Str::plural('learner', $insight['learner_count']) }}</span>
                                <span class="badge badge-doc">{{ $insight['total_steps'] }} {{ \Illuminate\Support\Str::plural('Step', $insight['total_steps']) }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3 lg:justify-end">
                            <a href="{{ $item['edit_url'] }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Edit</a>

                            @if ($item['public_url'])
                                <a href="{{ $item['public_url'] }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">View</a>
                            @endif

                            <button
                                type="button"
                                wire:click="toggleExpanded('{{ $item['key'] }}')"
                                class="text-sm font-medium text-muted hover:text-fg"
                            >
                                {{ $this->expanded === $item['key'] ? 'Hide learners' : 'Learners' }}
                            </button>

                            @if (in_array($item['status'], [\App\Enums\BuildStatus::Published, \App\Enums\BuildStatus::Suspended], true))
                                <button
                                    type="button"
                                    wire:click="toggleSuspended('{{ $item['key'] }}')"
                                    wire:confirm="{{ $item['is_suspended'] ? 'Restore this content and make it public again?' : 'Suspend this content? Learners will not be able to see it until you restore it.' }}"
                                    class="text-sm font-medium {{ $item['is_suspended'] ? 'text-success-ink' : 'text-danger-ink' }} hover:underline"
                                >
                                    {{ $item['is_suspended'] ? 'Restore' : 'Suspend' }}
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($this->expanded === $item['key'])
                        <div class="mt-4 border-t border-line pt-4">
                            @if ($insight['learners']->isEmpty())
                                <p class="text-sm text-muted">No learner progress recorded yet.</p>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[540px] text-left text-sm">
                                        <thead class="text-xs uppercase tracking-wide text-subtle">
                                            <tr>
                                                <th class="px-3 py-2 font-semibold">Learner</th>
                                                <th class="px-3 py-2 text-right font-semibold">Progress</th>
                                                <th class="px-3 py-2 font-semibold">Last activity</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($insight['learners'] as $row)
                                                <tr wire:key="learner-{{ $item['key'] }}-{{ $row['user']->id }}">
                                                    <td class="px-3 py-2">
                                                        <a href="{{ route('admin.users.show', $row['user']) }}" wire:navigate class="font-medium hover:underline">
                                                            {{ $row['user']->name }}
                                                        </a>
                                                        <span class="block text-xs text-muted">{{ '@'.$row['user']->username }}</span>
                                                    </td>
                                                    <td class="px-3 py-2 text-right">
                                                        <span class="font-medium tabular-nums">{{ $row['done'] }} / {{ $row['total'] }}</span>
                                                        <span class="block text-xs text-muted">{{ $row['percent'] }}%</span>
                                                    </td>
                                                    <td class="px-3 py-2 text-xs text-muted">{{ $row['last_at']?->diffForHumans() ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @if ($insight['learner_count'] > $insight['learners']->count())
                                    <p class="mt-2 text-xs text-muted">
                                        Showing the {{ $insight['learners']->count() }} learners with the most progress.
                                    </p>
                                @endif
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $this->content->links() }}
        </div>
    @endif
</div>
