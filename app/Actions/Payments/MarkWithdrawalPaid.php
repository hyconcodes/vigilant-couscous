<?php

namespace App\Actions\Payments;

use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Support\Notifications\PushNotifier;
use InvalidArgumentException;

final class MarkWithdrawalPaid
{
    public function __construct(private readonly PushNotifier $push) {}

    public function handle(User $reviewer, WithdrawalRequest $withdrawal, ?string $payoutReference = null): WithdrawalRequest
    {
        if ($withdrawal->status !== WithdrawalStatus::Approved) {
            throw new InvalidArgumentException('Approve the withdrawal before marking it paid.');
        }

        $withdrawal->forceFill([
            'status' => WithdrawalStatus::Paid,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'payout_reference' => $payoutReference,
        ])->save();

        $this->push->send(
            $withdrawal->user,
            'withdrawal_status',
            'Withdrawal paid',
            'Your withdrawal was marked paid.',
            route('studio.wallet'),
        );

        return $withdrawal->refresh();
    }
}
