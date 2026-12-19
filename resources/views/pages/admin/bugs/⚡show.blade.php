<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\BugStatus;
use App\Models\BugReport;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

new class extends Component
{
    public BugReport $bugReport;

    public string $adminNote = '';

    public function mount(BugReport $bugReport): void
    {
        Gate::authorize('access-admin');

        $this->bugReport = $bugReport->load(['user.profile', 'resolver']);
        $this->adminNote = (string) $bugReport->admin_note;
    }

    public function setStatus(string $status, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $target = BugStatus::tryFrom($status);

        if ($target === null) {
            return;
        }

        $this->bugReport->forceFill([
            'status' => $target,
            'resolved_at' => $target->isClosed() ? now() : null,
            'resolved_by' => $target->isClosed() ? auth()->id() : null,
        ])->save();

        $audit->handle(auth()->user(), 'bug.status', $this->bugReport, ['status' => $target->value]);

        $this->refreshReport();

        $this->dispatch('toast', type: 'success', message: 'Status set to '.$target->label().'.');
    }

    public function saveNote(RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $validated = $this->validate([
            'adminNote' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->bugReport->forceFill([
            'admin_note' => filled($validated['adminNote'] ?? null) ? trim((string) $validated['adminNote']) : null,
        ])->save();

        $audit->handle(auth()->user(), 'bug.noted', $this->bugReport);

        $this->refreshReport();

        $this->dispatch('toast', type: 'success', message: 'Note saved.');
    }

    private function refreshReport(): void
    {
        $this->bugReport = $this->bugReport->fresh(['user.profile', 'resolver']);
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    @php($report = $bugReport)

    <div class="flex flex-col gap-3">
        <a href="{{ route('admin.bugs.index') }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Back to bug reports</a>

        <div class="flex flex-wrap items-center gap-2">
            <h1 class="text-[28px] font-bold leading-tight">{{ $report->subject }}</h1>
            <x-ui.badge :tone="$report->status->tone()">{{ $report->status->label() }}</x-ui.badge>
        </div>

        <p class="text-sm text-muted">
            Reported {{ $report->created_at?->format('j M Y, H:i') }}
            @if ($report->user)
                by {{ $report->user->name }} · {{ $report->user->email }}
            @endif
        </p>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_1fr] lg:items-start">
        <div class="space-y-6">
            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">What happened</h2>
                <p class="mt-3 whitespace-pre-wrap text-sm leading-relaxed">{{ $report->description }}</p>
            </section>

            @if ($report->error_output)
                <section class="card p-5 md:p-6">
                    <h2 class="text-lg font-bold">Copied error or output</h2>
                    <pre class="mt-3 max-h-96 overflow-auto rounded-control bg-code p-4 text-xs leading-relaxed text-code-fg">{{ $report->error_output }}</pre>
                </section>
            @endif

            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">Screenshot</h2>

                @if ($report->hasScreenshot())
                    <a href="{{ route('admin.bugs.screenshot', $report) }}" target="_blank" rel="noopener" class="mt-3 block">
                        <img
                            src="{{ route('admin.bugs.screenshot', $report) }}"
                            alt="Screenshot attached to this bug report"
                            loading="lazy"
                            class="max-h-[520px] w-full rounded-control border border-line object-contain"
                        >
                    </a>
                    <p class="mt-2 text-xs text-muted">Only the learner and the team can open this image.</p>
                @else
                    <p class="mt-3 text-sm text-muted">No screenshot attached.</p>
                @endif
            </section>

            <section class="card p-5 md:p-6">
                <h2 class="text-lg font-bold">Internal note</h2>
                <p class="mt-1 text-sm text-muted">Only visible to superadmins. Use it to record what you found or changed.</p>

                <form wire:submit="saveNote" class="mt-4 space-y-3">
                    <label for="adminNote" class="sr-only">Internal note</label>
                    <textarea id="adminNote" wire:model="adminNote" rows="4" maxlength="5000" placeholder="Root cause, fix, follow-up…" class="field field-area"></textarea>

                    @error('adminNote')
                        <p class="text-xs font-medium text-danger-ink">{{ $message }}</p>
                    @enderror

                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveNote" variant="secondary" class="w-auto">
                        <span wire:loading.remove wire:target="saveNote">Save note</span>
                        <span wire:loading wire:target="saveNote">Saving…</span>
                    </x-ui.button>
                </form>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-subtle">Person</h2>

                @if ($report->user)
                    <div class="mt-3 flex items-center gap-3">
                        <x-ui.avatar :user="$report->user" size="md" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ $report->user->name }}</p>
                            <p class="truncate text-xs text-muted">{{ '@'.$report->user->username }}</p>
                        </div>
                    </div>

                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Email</dt>
                            <dd class="truncate font-medium">{{ $report->user->email }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Role</dt>
                            <dd class="font-medium">{{ $report->user->role->label() }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Joined</dt>
                            <dd class="font-medium">{{ $report->user->created_at?->format('j M Y') }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('admin.users.show', $report->user) }}" wire:navigate class="mt-4 inline-flex text-sm font-medium text-brand-fg hover:underline">
                        Open full account
                    </a>
                @else
                    <p class="mt-2 text-sm text-muted">The account has been deleted.</p>
                @endif
            </section>

            <section class="card p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-subtle">Context</h2>

                <dl class="mt-3 space-y-3 text-sm">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-subtle">Page</dt>
                        <dd class="mt-1 break-all text-muted">
                            @if ($report->page_url)
                                <a href="{{ $report->page_url }}" target="_blank" rel="noopener" class="text-brand-fg hover:underline">{{ $report->page_url }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-subtle">Browser</dt>
                        <dd class="mt-1 break-words text-xs text-muted">{{ $report->user_agent ?? '—' }}</dd>
                    </div>
                    @if ($report->resolved_at)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-subtle">Closed</dt>
                            <dd class="mt-1 text-muted">
                                {{ $report->resolved_at->format('j M Y, H:i') }}
                                @if ($report->resolver)
                                    · by {{ $report->resolver->name }}
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="card p-5">
                <h2 class="text-sm font-bold uppercase tracking-wide text-subtle">Attend to it</h2>

                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($report->status !== BugStatus::InProgress)
                        <button type="button" wire:click="setStatus('in_progress')" class="rounded-control border border-line bg-canvas px-3 py-2 text-sm font-medium hover:bg-chip">
                            Start working
                        </button>
                    @endif

                    @if ($report->status !== BugStatus::Resolved)
                        <button type="button" wire:click="setStatus('resolved')" class="rounded-control border border-success bg-success-soft px-3 py-2 text-sm font-semibold text-success-ink hover:opacity-90">
                            Mark resolved
                        </button>
                    @endif

                    @if ($report->status !== BugStatus::Open)
                        <button type="button" wire:click="setStatus('open')" class="rounded-control border border-line bg-canvas px-3 py-2 text-sm font-medium hover:bg-chip">
                            Reopen
                        </button>
                    @endif

                    @if ($report->status !== BugStatus::Dismissed)
                        <button
                            type="button"
                            wire:click="setStatus('dismissed')"
                            wire:confirm="Dismiss this report? Use this for duplicates or things that are not bugs."
                            class="rounded-control border border-line bg-canvas px-3 py-2 text-sm font-medium text-muted hover:bg-chip"
                        >
                            Dismiss
                        </button>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>