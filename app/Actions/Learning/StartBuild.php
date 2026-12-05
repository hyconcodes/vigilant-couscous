<?php

namespace App\Actions\Learning;

use App\Models\Build;
use App\Models\Enrollment;
use App\Models\Step;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class StartBuild
{
    public function handle(User $user, Build $build, ?Step $startStep = null): Enrollment
    {
        return DB::transaction(function () use ($user, $build, $startStep): Enrollment {
            $enrollment = Enrollment::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'enrollable_type' => $build->getMorphClass(),
                    'enrollable_id' => $build->id,
                ],
                [
                    'started_at' => now(),
                    'last_step_id' => $startStep?->id,
                ],
            );

            if (! $enrollment->started_at) {
                $enrollment->started_at = now();
            }

            if ($startStep && ! $enrollment->last_step_id) {
                $enrollment->last_step_id = $startStep->id;
            }

            $enrollment->save();

            return $enrollment;
        });
    }
}
