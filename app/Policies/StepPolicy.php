<?php

namespace App\Policies;

use App\Models\Step;
use App\Models\User;

class StepPolicy
{
    public function update(User $user, Step $step): bool
    {
        return $user->isSuperadmin() || $step->build->isOwnedBy($user);
    }

    public function delete(User $user, Step $step): bool
    {
        return $user->isSuperadmin() || $step->build->isOwnedBy($user);
    }
}
