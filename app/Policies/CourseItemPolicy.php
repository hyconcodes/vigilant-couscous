<?php

namespace App\Policies;

use App\Models\CourseItem;
use App\Models\User;

class CourseItemPolicy
{
    public function update(User $user, CourseItem $item): bool
    {
        return $user->isSuperadmin() || $item->course->isOwnedBy($user);
    }

    public function delete(User $user, CourseItem $item): bool
    {
        return $user->isSuperadmin() || $item->course->isOwnedBy($user);
    }
}
