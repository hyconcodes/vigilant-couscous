<?php

use App\Actions\Audit\RecordAuditEntry;
use App\Actions\Payments\ApproveWithdrawal;
use App\Actions\Payments\MarkWithdrawalPaid;
use App\Actions\Payments\RejectWithdrawal;
use App\Enums\WithdrawalStatus;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /** @var array<int, string> */
    public array $references = [];

    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function openWithdrawals()
    {
        return WithdrawalRequest::query()
            ->with(['user.payoutAccount', 'reviewer'])
            ->whereIn('status', [WithdrawalStatus::Pending->value, WithdrawalStatus::Approved->value])
            ->oldest()
            ->get();
    }

    #[Computed]
    public function history()
    {
        return WithdrawalRequest::query()
            ->with(['user', 'reviewer'])
            ->whereIn('status', [WithdrawalStatus::Paid->value, WithdrawalStatus::Rejected->value])
            ->latest('reviewed_at')
            ->limit(30)
            ->get();
    }

    public function approve(int $id, ApproveWithdrawal $approve, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $withdrawal = WithdrawalRequest::query()->findOrFail($id);
        Gate::authorize('review', $withdrawal);

        $approve->handle(auth()->user(), $withdrawal);
        $audit->handle(auth()->user(), 'withdrawal.approved', $withdrawal, ['amount_minor' => $withdrawal->amount_minor]);
        unset($this->openWithdrawals, $this->history);
        $this->dispatch('toast', type: 'success', message: 'Withdrawal approved.');
    }

    public function markPaid(int $id, MarkWithdrawalPaid $markPaid, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $withdrawal = WithdrawalRequest::query()->findOrFail($id);
        Gate::authorize('review', $withdrawal);

        $markPaid->handle(auth()->user(), $withdrawal, $this->references[$id] ?? null);
        $audit->handle(auth()->user(), 'withdrawal.paid', $withdrawal, ['payout_reference' => $this->references[$id] ?? null]);
        unset($this->references[$id], $this->openWithdrawals, $this->history);
        $this->dispatch('toast', type: 'success', message: 'Withdrawal marked paid.');
    }

    public function reject(int $id, RejectWithdrawal $reject, RecordAuditEntry $audit): void
    {
        Gate::authorize('access-admin');

        $withdrawal = WithdrawalRequest::query()->findOrFail($id);
        Gate::authorize('review', $withdrawal);

        $reject->handle(auth()->user(), $withdrawal, 'Rejected by an admin.');
        $audit->handle(auth()->user(), 'withdrawal.rejected', $withdrawal, ['amount_minor' => $withdrawal->amount_minor]);
        unset($this->openWithdrawals, $this->history);
        $this->dispatch('toast', type: 'success', message: 'Withdrawal rejected and returned to the wallet.');
    }
};
?>

<div class="mx-auto max-w-[1100px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Withdrawals</h1>
            <p class="max-w-2xl text-muted">Approve requests, then mark them paid once the transfer is sent.</p>
        </div>
        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    <section class="mt-8">
        <h2 class="text-xl font-bold">Open requests</h2>

        @if ($this->openWithdrawals->isEmpty())
            <div class="card mt-4 p-6 text-sm text-muted">No open withdrawal requests.</div>
        @else
            <div class="mt-4 space-y-4">
                @foreach ($this->openWithdrawals as $withdrawal)
                    <article class="card p-5" wire:key="withdrawal-{{ $withdrawal->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-bold tabular-nums">{{ $withdrawal->user->name }} · {{ $withdrawal->formattedAmount() }}</p>
                                <p class="text-sm text-muted">{{ $withdrawal->created_at?->format('j M Y, H:i') }} · {{ $withdrawal->currency->value }}</p>
                                @if ($withdrawal->user->payoutAccount)
                                    <p class="mt-1 text-xs text-muted">
                                        {{ $withdrawal->user->payoutAccount->bank_name }} ·
                                        {{ $withdrawal->user->payoutAccount->account_name }} ·
                                        {{ $withdrawal->user->payoutAccount->maskedAccountNumber() }}
                                    </p>
                                @else
                                    <p class="mt-1 text-xs font-medium text-danger-ink">No payout account on file.</p>
                                @endif
                            </div>
                            <x-ui.badge :tone="$withdrawal->status === WithdrawalStatus::Pending ? 'paid' : 'locked'">
                                {{ $withdrawal->status->label() }}
                            </x-ui.badge>
                        </div>

                        <div class="mt-4 flex flex-wrap items-end gap-2">
                            @if ($withdrawal->status === WithdrawalStatus::Pending)
                                <x-ui.button type="button" wire:click="approve({{ $withdrawal->id }})" class="w-auto">Approve</x-ui.button>
                            @else
                                <div class="min-w-[220px] flex-1">
                                    <label for="reference-{{ $withdrawal->id }}" class="block text-sm font-medium text-fg">Payout reference</label>
                                    <input id="reference-{{ $withdrawal->id }}" type="text" wire:model="references.{{ $withdrawal->id }}" class="field mt-1.5" placeholder="Bank transfer reference">
                                </div>
                                <x-ui.button type="button" wire:click="markPaid({{ $withdrawal->id }})" class="w-auto">Mark paid</x-ui.button>
                            @endif

                            <button
                                type="button"
                                wire:click="reject({{ $withdrawal->id }})"
                                wire:confirm="Reject this withdrawal and return the amount to the wallet?"
                                class="text-sm font-medium text-danger-ink hover:underline"
                            >
                                Reject
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mt-10">
        <h2 class="text-xl font-bold">Recent decisions</h2>

        @if ($this->history->isEmpty())
            <div class="card mt-4 p-6 text-sm text-muted">No decisions yet.</div>
        @else
            <div class="card mt-4 divide-y divide-line">
                @foreach ($this->history as $withdrawal)
                    <div class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <p class="font-semibold tabular-nums">{{ $withdrawal->user->name }} · {{ $withdrawal->formattedAmount() }}</p>
                            <p class="text-xs text-muted">
                                {{ $withdrawal->status->label() }}
                                @if ($withdrawal->reviewer) · reviewed by {{ $withdrawal->reviewer->name }} @endif
                                @if ($withdrawal->payout_reference) · {{ $withdrawal->payout_reference }} @endif
                            </p>
                        </div>
                        <x-ui.badge :tone="$withdrawal->status === WithdrawalStatus::Paid ? 'free' : 'locked'">
                            {{ $withdrawal->status->label() }}
                        </x-ui.badge>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
