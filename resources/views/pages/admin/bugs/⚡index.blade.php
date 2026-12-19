<?php

use App\Enums\BugStatus;
use App\Models\BugReport;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'open';

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function reports()
    {
        $search = trim($this->search);

        return BugReport::query()
            ->with('user')
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('subject', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('name', 'like', '%'.$search.'%')
                                ->orWhere('username', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->latest('id')
            ->paginate(20);
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function counts(): array
    {
        return [
            'open' => BugReport::query()->where('status', BugStatus::Open)->count(),
            'in_progress' => BugReport::query()->where('status', BugStatus::InProgress)->count(),
            'resolved' => BugReport::query()->where('status', BugStatus::Resolved)->count(),
            'all' => BugReport::query()->count(),
        ];
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Bug reports</h1>
            <p class="max-w-2xl text-muted">
                Everything learners report, with their account, the page they were on and any error output.
            </p>
        </div>

        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Open</p>
            <p class="mt-1 text-2xl font-bold tabular-nums {{ $this->counts['open'] > 0 ? 'text-amber-ink' : '' }}">{{ number_format($this->counts['open']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">In progress</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->counts['in_progress']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">Resolved</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->counts['resolved']) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-subtle">All reports</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ number_format($this->counts['all']) }}</p>
        </div>
    </div>

    <div class="card mt-6 p-4 md:p-5">
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Search</span>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Subject, description, name or email" class="field mt-1.5">
            </label>

            <label class="block">
                <span class="text-xs font-semibold uppercase tracking-wide text-subtle">Status</span>
                <select wire:model.live="status" class="field mt-1.5">
                    <option value="open">Open</option>
                    <option value="in_progress">In progress</option>
                    <option value="resolved">Resolved</option>
                    <option value="dismissed">Dismissed</option>
                    <option value="all">All statuses</option>
                </select>
            </label>
        </div>
    </div>

    @if ($this->reports->isEmpty())
        <div class="card mt-6 p-8 text-center text-sm text-muted">
            No bug reports match this filter.
        </div>
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Report</th>
                        <th class="px-4 py-3 font-semibold">Person</th>
                        <th class="px-4 py-3 font-semibold">Page</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold">Reported</th>
                        <th class="px-4 py-3 text-right font-semibold"><span class="sr-only">Open</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($this->reports as $report)
                        <tr wire:key="bug-{{ $report->id }}" class="transition hover:bg-chip">
                            <td class="px-4 py-3">
                                <p class="max-w-[280px] truncate font-medium">{{ $report->subject }}</p>
                                @if ($report->hasScreenshot())
                                    <p class="mt-0.5 text-xs text-muted">Has screenshot</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $report->user?->name ?? 'Deleted user' }}</p>
                                <p class="truncate text-xs text-muted">{{ $report->user?->email ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="max-w-[220px] truncate text-xs text-muted" title="{{ $report->page_url }}">
                                    {{ $report->page_url ? parse_url($report->page_url, PHP_URL_PATH) : '—' }}
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :tone="$report->status->tone()">{{ $report->status->label() }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $report->created_at?->format('j M, H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.bugs.show', $report) }}" wire:navigate class="inline-flex items-center gap-1 rounded-control px-2 py-1 text-sm font-medium text-brand-fg hover:bg-chip">
                                    View
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $this->reports->links() }}
        </div>
    @endif
</div>