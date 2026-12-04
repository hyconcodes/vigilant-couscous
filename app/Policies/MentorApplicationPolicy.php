<?php

namespace App\Policies;

use App\Enums\MentorApplicationStatus;
use App\Enums\Role;
use App\Models\MentorApplication;
use App\Models\User;

class MentorApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function view(User $user, MentorApplication $application): bool
    {
        return $user->id === $application->user_id || $user->isSuperadmin();
    }

    public function create(User $user): bool
    {
        if ($user->role !== Role::Learner) {
            return false;
        }

        return ! $user->mentorApplication()
            ->whereIn('status', [MentorApplicationStatus::Pending, MentorApplicationStatus::Approved])
            ->exists();
    }

    public function review(User $user, MentorApplication $application): bool
    {
        return $user->isSuperadmin() && $application->isPending();
    }

    public function update(User $user, MentorApplication $application): bool
    {
        return false;
    }

    public function delete(User $user, MentorApplication $application): bool
    {
        return false;
    }
}
