<?php

use App\Actions\Mentor\ApproveMentorApplication;
use App\Actions\Mentor\RejectMentorApplication;
use App\Enums\MentorApplicationStatus;
use App\Models\MentorApplication;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $statusFilter = 'pending';

    public string $note = '';

    public string $statusMessage = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', MentorApplication::class);
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function applications()
    {
        return MentorApplication::query()
            ->with('user')
            ->when(
                $this->statusFilter !== 'all',
                fn ($query) => $query->where('status', $this->statusFilter),
            )
            ->latest()
            ->paginate(10);
    }

    public function approve(int $id): void
    {
        $application = MentorApplication::query()->findOrFail($id);

        $this->authorize('review', $application);

        app(ApproveMentorApplication::class)->handle($application, auth()->user(), $this->note ?: null);

        $this->note = '';
        $this->statusMessage = 'Mentor approved. The audit log has the decision.';
        unset($this->applications);
    }

    public function reject(int $id): void
    {
        $application = MentorApplication::query()->findOrFail($id);

        $this->authorize('review', $application);

        app(RejectMentorApplication::class)->handle($application, auth()->user(), $this->note ?: null);

        $this->note = '';
        $this->statusMessage = 'Application rejected. The audit log has the decision.';
        unset($this->applications);
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Admin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-tight">Mentor applications</h1>
            <p class="text-muted">Approving an application gives the learner publishing access.</p>
        </div>

        <div class="w-full md:w-56">
            <label for="statusFilter" class="block text-sm font-medium text-ink">Show</label>
            <select id="statusFilter" wire:model.live="statusFilter" class="field mt-1.5">
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="all">All</option>
            </select>
        </div>
    </div>

    @if ($statusMessage !== '')
        <x-ui.alert tone="success" class="mt-6">{{ $statusMessage }}</x-ui.alert>
    @endif

    <div class="mt-6">
        <label for="reviewNote" class="block text-sm font-medium text-ink">Review note (optional)</label>
        <input id="reviewNote" type="text" wire:model="note" class="field mt-1.5" placeholder="Saved with the decision">
        <p class="mt-1 text-xs text-muted">Admin actions are logged.</p>
    </div>

    @if ($this->applications->isEmpty())
        <div class="card mt-6 p-8 text-center">
            <h2 class="text-lg font-bold">No applications here</h2>
            <p class="mt-1 text-sm text-muted">New Mentor applications will show up in this queue.</p>
        </div>
    @else
        <div class="mt-6 space-y-4">
            @foreach ($this->applications as $application)
                <article class="card p-5" wire:key="application-{{ $application->id }}">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold">{{ $application->user->name }}</h2>
                                <span class="chip">&#64;{{ $application->user->username }}</span>
                                <span class="chip">{{ $application->user->email }}</span>
                                <x-ui.badge :tone="$application->status === MentorApplicationStatus::Pending ? 'locked' : ($application->status === MentorApplicationStatus::Approved ? 'free' : 'error')">
                                    {{ $application->status->label() }}
                                </x-ui.badge>
                            </div>
                            <p class="mt-1 text-xs text-muted">Applied {{ $application->created_at->format('M j, Y') }}</p>
                        </div>

                        @if ($application->isPending())
                            <div class="flex shrink-0 gap-2">
                                <x-ui.button
                                    type="button"
                                    wire:click="approve({{ $application->id }})"
                                    wire:confirm="Approve this Mentor application? This is logged."
                                    class="w-auto"
                                >
                                    Approve
                                </x-ui.button>
                                <x-ui.button
                                    type="button"
                                    variant="danger"
                                    wire:click="reject({{ $application->id }})"
                                    wire:confirm="Reject this Mentor application? This is logged."
                                    class="w-auto"
                                >
                                    Reject
                                </x-ui.button>
                            </div>
                        @endif
                    </div>

                    <dl class="mt-4 grid gap-4 md:grid-cols-2">
                        <div>
                            <dt class="text-sm font-semibold">What they will teach</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm text-muted">{{ $application->pitch }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-semibold">Experience</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm text-muted">{{ $application->expertise }}</dd>
                        </div>
                    </dl>

                    @if (! empty($application->sample_links))
                        <div class="mt-4">
                            <p class="text-sm font-semibold">Sample links</p>
                            <ul class="mt-1 space-y-1 text-sm">
                                @foreach ($application->sample_links as $link)
                                    <li>
                                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-600 underline underline-offset-2">
                                            {{ $link }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($application->note)
                        <p class="mt-4 rounded-control bg-chip px-3 py-2 text-sm text-muted">Note: {{ $application->note }}</p>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $this->applications->links() }}
        </div>
    @endif
</div>
