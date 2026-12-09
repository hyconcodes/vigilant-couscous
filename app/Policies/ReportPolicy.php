<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ReportPolicy
{
    public function create(User $user, mixed $reportable = null): bool
    {
        if ($reportable instanceof Model) {
            return $reportable->getAttribute('user_id') !== $user->id;
        }

        return true;
    }

    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function update(User $user, Report $report): bool
    {
        return $user->isSuperadmin();
    }
}
