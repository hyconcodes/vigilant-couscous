<?php

namespace App\Policies;

use App\Models\PathPhase;
use App\Models\User;

class PathPhasePolicy
{
    public function update(User $user, PathPhase $phase): bool
    {
        return $user->isSuperadmin() || $phase->path->isOwnedBy($user);
    }

    public function delete(User $user, PathPhase $phase): bool
    {
        return $user->isSuperadmin() || $phase->path->isOwnedBy($user);
    }
}
