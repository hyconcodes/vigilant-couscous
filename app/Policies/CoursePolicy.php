<?php

namespace App\Policies;

use App\Enums\BuildStatus;
use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function view(?User $user, Course $course): bool
    {
        if ($course->status === BuildStatus::Suspended) {
            return $user !== null && $user->isSuperadmin();
        }

        if ($course->isVisibleTo($user)) {
            return true;
        }

        return $user !== null && ($course->isOwnedBy($user) || $user->isSuperadmin());
    }

    public function create(User $user): bool
    {
        return $user->role->canPublish();
    }

    public function update(User $user, Course $course): bool
    {
        if ($course->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $course->isOwnedBy($user);
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->isSuperadmin() || $course->isOwnedBy($user);
    }

    public function publish(User $user, Course $course): bool
    {
        if ($course->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $course->isOwnedBy($user);
    }

    public function unpublish(User $user, Course $course): bool
    {
        if ($course->status === BuildStatus::Suspended) {
            return $user->isSuperadmin();
        }

        return $user->isSuperadmin() || $course->isOwnedBy($user);
    }
}
