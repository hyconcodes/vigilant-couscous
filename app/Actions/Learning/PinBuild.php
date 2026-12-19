<?php

namespace App\Actions\Learning;

use App\Models\Build;
use App\Models\BuildPin;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Pins a Build to the learner's dashboard. Pinning again unpins it.
 */
final class PinBuild
{
    public const LIMIT = 6;

    public function handle(User $user, Build $build): bool
    {
        $existing = BuildPin::query()
            ->where('user_id', $user->id)
            ->where('build_id', $build->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        if ($user->pinnedBuilds()->count() >= self::LIMIT) {
            throw ValidationException::withMessages([
                'pin' => 'You can pin up to '.self::LIMIT.' Builds. Unpin one first.',
            ]);
        }

        BuildPin::query()->create([
            'user_id' => $user->id,
            'build_id' => $build->id,
        ]);

        return true;
    }
}
