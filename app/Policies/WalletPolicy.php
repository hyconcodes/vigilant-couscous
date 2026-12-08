<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function view(User $user, Wallet $wallet): bool
    {
        return $user->isSuperadmin() || $wallet->user_id === $user->id;
    }

    public function requestWithdrawal(User $user, Wallet $wallet): bool
    {
        return $wallet->user_id === $user->id;
    }
}
