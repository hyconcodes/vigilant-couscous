<?php

namespace App\Contracts;

use App\Models\Step;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

interface HasAccess
{
    public function canAccessContent(User $user, Model $content): bool;

    public function canAccessStep(User $user, Step $step): bool;
}
