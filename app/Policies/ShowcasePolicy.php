<?php

namespace App\Policies;

use App\Models\Showcase;
use App\Models\User;

class ShowcasePolicy
{
    public function view(?User $user, Showcase $showcase): bool
    {
        return $showcase->isVisibleTo($user);
    }

    public function update(User $user, Showcase $showcase): bool
    {
        return $showcase->isOwnedBy($user);
    }

    public function delete(User $user, Showcase $showcase): bool
    {
        return $showcase->isOwnedBy($user) || $user->isSuperadmin();
    }
}
