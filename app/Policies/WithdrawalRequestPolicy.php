<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WithdrawalRequest;

class WithdrawalRequestPolicy
{
    public function view(User $user, WithdrawalRequest $withdrawal): bool
    {
        return $user->isSuperadmin() || $withdrawal->user_id === $user->id;
    }

    public function review(User $user, WithdrawalRequest $withdrawal): bool
    {
        return $user->isSuperadmin();
    }
}
