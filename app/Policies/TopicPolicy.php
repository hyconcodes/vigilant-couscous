<?php

namespace App\Policies;

use App\Models\Topic;
use App\Models\User;

class TopicPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user, Topic $topic): bool
    {
        return $user->isSuperadmin();
    }

    public function delete(User $user, Topic $topic): bool
    {
        return $user->isSuperadmin()
            && ! $topic->builds()->exists()
            && ! $topic->courses()->exists()
            && ! $topic->children()->exists();
    }
}
