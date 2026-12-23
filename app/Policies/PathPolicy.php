<?php

namespace App\Policies;

use App\Enums\BuildStatus;
use App\Models\Path;
use App\Models\User;

class PathPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function view(?User $user, Path $path): bool
    {
        if ($path->status === BuildStatus::Suspended) {
            return $user !== null && $user->isSuperadmin();
        }

        if ($path->isVisibleTo($user)) {
            return true;
        }

        return $user !== null && ($path->isOwnedBy($user) || $user->isSuperadmin());
    }

    public function create(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function update(User $user, Path $path): bool
    {
        if ($path->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $path->isOwnedBy($user);
    }

    public function delete(User $user, Path $path): bool
    {
        return $user->isSuperadmin() || $path->isOwnedBy($user);
    }

    public function publish(User $user, Path $path): bool
    {
        if ($path->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $path->isOwnedBy($user);
    }

    public function unpublish(User $user, Path $path): bool
    {
        if ($path->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $path->isOwnedBy($user);
    }
}
