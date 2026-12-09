<?php

namespace App\Policies;

use App\Models\Thread;
use App\Models\User;

class ThreadPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Thread $thread): bool
    {
        return $user->isSuperadmin() || $thread->user_id === $user->id;
    }

    public function delete(User $user, Thread $thread): bool
    {
        return $user->isSuperadmin() || $thread->user_id === $user->id;
    }
}
