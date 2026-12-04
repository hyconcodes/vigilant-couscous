<?php

namespace App\Policies;

use App\Models\Price;
use App\Models\User;

class PricePolicy
{
    public function view(?User $user, Price $price): bool
    {
        return true;
    }

    public function update(User $user, Price $price): bool
    {
        $sellable = $price->sellable;

        return $user->isSuperadmin() || ($sellable && $sellable->owner_id === $user->id);
    }
}
