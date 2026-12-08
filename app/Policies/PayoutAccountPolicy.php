<?php

namespace App\Policies;

use App\Models\PayoutAccount;
use App\Models\User;

class PayoutAccountPolicy
{
    public function view(User $user, PayoutAccount $account): bool
    {
        return $user->isSuperadmin() || $account->user_id === $user->id;
    }

    public function update(User $user, PayoutAccount $account): bool
    {
        return $account->user_id === $user->id;
    }
}
