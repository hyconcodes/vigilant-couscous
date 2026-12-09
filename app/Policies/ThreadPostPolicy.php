<?php

namespace App\Policies;

use App\Models\ThreadPost;
use App\Models\User;

class ThreadPostPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, ThreadPost $post): bool
    {
        return $user->isSuperadmin() || $post->user_id === $user->id;
    }

    public function delete(User $user, ThreadPost $post): bool
    {
        return $user->isSuperadmin() || $post->user_id === $user->id;
    }
}
