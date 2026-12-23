<?php

namespace App\Support\Auth;

use App\Enums\Role;
use App\Models\User;

final class LoginDestination
{
    public function for(User $user): string
    {
        if ($user->role === Role::Learner && $user->quizAttempts()->doesntExist()) {
            return route('quiz.show');
        }

        return route('explore');
    }
}
