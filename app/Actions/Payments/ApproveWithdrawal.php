<?php

namespace App\Actions\Payments;

use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\WithdrawalRequest;
use InvalidArgumentException;

final class ApproveWithdrawal
{
    public function handle(User $reviewer, WithdrawalRequest $withdrawal): WithdrawalRequest
    {
        if ($withdrawal->status !== WithdrawalStatus::Pending) {
            throw new InvalidArgumentException('Only pending withdrawals can be approved.');
        }

        $withdrawal->forceFill([
            'status' => WithdrawalStatus::Approved,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
        ])->save();

        return $withdrawal->refresh();
    }
}
