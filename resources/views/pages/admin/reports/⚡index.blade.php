<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\CommentStatus;
use App\Enums\PostStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\Report;
use App\Models\Thread;
use App\Models\ThreadPost;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function openReports()
    {
        return Report::query()
            ->open()
            ->with(['reporter', 'reportable'])
            ->oldest()
            ->get();
    }

    #[Computed]
    public function recentReports()
    {
        return Report::query()
            ->whereIn('status', [ReportStatus::Resolved->value, ReportStatus::Dismissed->value])
            ->with(['reporter', 'reviewer', 'reportable'])
            ->latest('reviewed_at')
            ->limit(20)
            ->get();
    }

    public function hide(int $id, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $report = Report::query()->open()->with('reportable')->findOrFail($id);
        $reportable = $report->reportable;

        if ($reportable instanceof Comment) {
            $reportable->forceFill(['status' => CommentStatus::Hidden])->save();
        } elseif ($reportable instanceof Thread || $reportable instanceof ThreadPost) {
            $reportable->forceFill(['status' => PostStatus::Hidden])->save();
        }

        $report->forceFill([
            'status' => ReportStatus::Resolved,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'resolution_note' => 'Content hidden.',
        ])->save();

        $audit->handle(auth()->user(), 'report.content_hidden', $report, [
            'reportable_type' => $report->reportable_type,
            'reportable_id' => $report->reportable_id,
        ]);

        unset($this->openReports, $this->recentReports);
        $this->dispatch('toast', type: 'success', message: 'Content hidden and report resolved.');
    }

    public function dismiss(int $id, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $report = Report::query()->open()->findOrFail($id);

        $report->forceFill([
            'status' => ReportStatus::Dismissed,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'resolution_note' => 'No action needed.',
        ])->save();

        $audit->handle(auth()->user(), 'report.dismissed', $report);
        unset($this->openReports, $this->recentReports);
        $this->dispatch('toast', type: 'success', message: 'Report dismissed.');
    }

    public function typeLabel(?string $type): string
    {
        return match ($type) {
            Comment::class => 'Comment',
            Thread::class => 'Thread',
            ThreadPost::class => 'Reply',
            default => 'Content',
        };
    }

    public function excerpt(?object $reportable): string
    {
        if (! $reportable) {
            return 'Content removed.';
        }

        $text = $reportable->title ?? $reportable->body ?? '';

        return \Illuminate\Support\Str::limit((string) $text, 180);
    }

    public function contentUrl(?object $reportable): ?string
    {
        if ($reportable instanceof Thread) {
            return route('community.thread', ['space' => $reportable->space, 'thread' => $reportable]);
        }

        if ($reportable instanceof ThreadPost) {
            return route('community.thread', ['space' => $reportable->thread->space, 'thread' => $reportable->thread]);
        }

        return null;
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Reports</h1>
            <p class="max-w-2xl text-muted">Review reported community content. Hide it or dismiss the report.</p>
        </div>
        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    <section class="mt-8">
        <h2 class="text-xl font-bold">Open reports</h2>

        @if ($this->openReports->isEmpty())
            <div class="card mt-4 p-6 text-sm text-muted">Nothing to review.</div>
        @else
            <div class="mt-4 space-y-3">
                @foreach ($this->openReports as $report)
                    <article class="card p-5" wire:key="report-{{ $report->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.badge tone="locked">{{ $this->typeLabel($report->reportable_type) }}</x-ui.badge>
                                    <span class="text-sm font-semibold">{{ ReportReason::tryFrom($report->reason)?->label() ?? $report->reason }}</span>
                                    <span class="text-xs text-muted">by {{ $report->reporter?->name }}</span>
                                </div>
                                <p class="mt-2 text-sm text-muted">{{ $this->excerpt($report->reportable) }}</p>
                                @if ($report->details)
                                    <p class="mt-2 text-xs text-muted">“{{ $report->details }}”</p>
                                @endif
                                <p class="mt-2 text-xs text-muted">{{ $report->created_at?->diffForHumans() }}</p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if ($url = $this->contentUrl($report->reportable))
                                    <a href="{{ $url }}" wire:navigate class="text-sm font-medium text-brand-fg hover:underline">Open</a>
                                @endif
                                <button type="button" wire:click="hide({{ $report->id }})" wire:confirm="Hide this content and resolve the report?" class="text-sm font-medium text-danger-ink hover:underline">Hide content</button>
                                <button type="button" wire:click="dismiss({{ $report->id }})" class="text-sm font-medium text-muted hover:text-fg">Dismiss</button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-10">
        <h2 class="text-xl font-bold">Recent decisions</h2>

        @if ($this->recentReports->isEmpty())
            <div class="card mt-4 p-6 text-sm text-muted">No decisions yet.</div>
        @else
            <div class="card mt-4 divide-y divide-line">
                @foreach ($this->recentReports as $report)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <p class="text-sm font-semibold">{{ $this->typeLabel($report->reportable_type) }} · {{ ReportReason::tryFrom($report->reason)?->label() ?? $report->reason }}</p>
                            <p class="text-xs text-muted">
                                {{ $report->status->label() }}
                                @if ($report->reviewer) · by {{ $report->reviewer->name }} @endif
                                @if ($report->reviewed_at) · {{ $report->reviewed_at->format('j M Y, H:i') }} @endif
                            </p>
                        </div>
                        <x-ui.badge :tone="$report->status === ReportStatus::Resolved ? 'free' : 'locked'">{{ $report->status->label() }}</x-ui.badge>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
