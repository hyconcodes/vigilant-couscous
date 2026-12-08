<?php

namespace App\Actions\Payments;

use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\WithdrawalRequest;
use InvalidArgumentException;

final class MarkWithdrawalPaid
{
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

        return $withdrawal->refresh();
    }
}
