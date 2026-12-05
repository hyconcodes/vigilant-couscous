<?php

namespace App\Policies;

use App\Models\PlaylistItem;
use App\Models\User;

class PlaylistItemPolicy
{
    public function update(User $user, PlaylistItem $item): bool
    {
        return $user->isSuperadmin() || $item->playlist->isOwnedBy($user);
    }

    public function delete(User $user, PlaylistItem $item): bool
    {
        return $user->isSuperadmin() || $item->playlist->isOwnedBy($user);
    }
}
