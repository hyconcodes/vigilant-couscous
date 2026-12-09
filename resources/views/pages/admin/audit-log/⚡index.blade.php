<?php

use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public function mount(): void
    {
        Gate::authorize('viewAny', AuditLog::class);
    }

    #[Computed]
    public function logs()
    {
        return AuditLog::query()->with('actor')->latest()->paginate(25);
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="space-y-2">
        <span class="chip">Admin</span>
        <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Audit log</h1>
        <p class="text-muted">Admin actions are recorded here. Entries are read-only.</p>
    </div>

    @if ($this->logs->isEmpty())
        <div class="card mt-6 p-8 text-center">
            <h2 class="text-lg font-bold">No entries yet</h2>
            <p class="mt-1 text-sm text-muted">Approving a Mentor or changing settings will add the first entry.</p>
        </div>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($this->logs as $log)
                <article class="card p-4" wire:key="audit-{{ $log->id }}">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">{{ $log->actor?->name ?? 'System' }}</span>
                            <span class="chip">{{ $log->action }}</span>
                        </div>
                        <time class="text-xs text-muted" datetime="{{ $log->created_at->toIso8601String() }}">
                            {{ $log->created_at->format('M j, Y H:i') }}
                        </time>
                    </div>

                    @if ($log->auditable_type)
                        <p class="mt-2 text-xs text-muted">
                            Target: {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                        </p>
                    @endif

                    @if ($log->meta)
                        <pre class="ink-panel mt-3 text-xs" tabindex="0" aria-label="Audit metadata">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $this->logs->links() }}
        </div>
    @endif
</div>
