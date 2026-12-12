<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\CreatePasswordNotification;
use Illuminate\Support\Facades\Password;

final class SendCreatePasswordLink
{
    public function handle(User $user, bool $onlyOnce = false): bool
    {
        if ($user->hasPassword()) {
            return false;
        }

        if ($onlyOnce && ($user->password_setup_sent_at !== null || $user->password_set_at !== null)) {
            return false;
        }

        $status = Password::broker('setup')->sendResetLink(
            ['email' => $user->email],
            function (User $user, string $token): string {
                $user->notify(new CreatePasswordNotification($token));

                $user->forceFill(['password_setup_sent_at' => now()])->save();

                return Password::RESET_LINK_SENT;
            },
        );

        return $status === Password::RESET_LINK_SENT;
    }
}
