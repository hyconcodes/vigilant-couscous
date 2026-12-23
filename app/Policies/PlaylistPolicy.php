<?php

namespace App\Policies;

use App\Enums\BuildStatus;
use App\Models\Playlist;
use App\Models\User;

class PlaylistPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function view(?User $user, Playlist $playlist): bool
    {
        if ($playlist->status === BuildStatus::Suspended) {
            return $user !== null && $user->isSuperadmin();
        }

        if ($playlist->isVisibleTo($user)) {
            return true;
        }

        return $user !== null && ($playlist->isOwnedBy($user) || $user->isSuperadmin());
    }

    public function create(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function update(User $user, Playlist $playlist): bool
    {
        if ($playlist->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $playlist->isOwnedBy($user);
    }

    public function delete(User $user, Playlist $playlist): bool
    {
        return $user->isSuperadmin() || $playlist->isOwnedBy($user);
    }

    public function publish(User $user, Playlist $playlist): bool
    {
        if ($playlist->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $playlist->isOwnedBy($user);
    }

    public function unpublish(User $user, Playlist $playlist): bool
    {
        if ($playlist->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $playlist->isOwnedBy($user);
    }
}
