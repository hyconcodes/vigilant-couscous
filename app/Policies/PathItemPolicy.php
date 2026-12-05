<?php

namespace App\Policies;

use App\Models\PathItem;
use App\Models\User;

class PathItemPolicy
{
    public function update(User $user, PathItem $item): bool
    {
        return $user->isSuperadmin() || $item->phase->path->isOwnedBy($user);
    }

    public function delete(User $user, PathItem $item): bool
    {
        return $user->isSuperadmin() || $item->phase->path->isOwnedBy($user);
    }
}
