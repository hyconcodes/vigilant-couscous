<?php

namespace App\Actions\Profile;

use App\Enums\ThemePreference;
use App\Models\Profile;
use App\Models\User;
use InvalidArgumentException;

final class UpdateThemePreference
{
    public function handle(?User $user, ThemePreference|string $theme): ?Profile
    {
        if (! $user) {
            return null;
        }

        $preference = $theme instanceof ThemePreference
            ? $theme
            : ThemePreference::tryFrom($theme);

        if (! $preference) {
            throw new InvalidArgumentException('Invalid theme preference.');
        }

        $profile = $user->profile()->firstOrCreate();
        $profile->forceFill(['theme' => $preference])->save();

        return $profile;
    }
}
