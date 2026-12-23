<?php

namespace App\Policies;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\User;

class BuildPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function view(?User $user, Build $build): bool
    {
        if ($build->status === BuildStatus::Suspended) {
            return $user !== null && $user->isSuperadmin();
        }

        if ($build->isVisibleTo($user)) {
            return true;
        }

        return $user !== null && ($build->isOwnedBy($user) || $user->isSuperadmin());
    }

    public function create(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function update(User $user, Build $build): bool
    {
        if ($build->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $build->isOwnedBy($user);
    }

    public function delete(User $user, Build $build): bool
    {
        return $user->isSuperadmin() || $build->isOwnedBy($user);
    }

    public function publish(User $user, Build $build): bool
    {
        if ($build->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $build->isOwnedBy($user);
    }

    public function unpublish(User $user, Build $build): bool
    {
        if ($build->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $build->isOwnedBy($user);
    }

    public function preview(User $user, Build $build): bool
    {
        if ($build->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $build->isOwnedBy($user);
    }
}
