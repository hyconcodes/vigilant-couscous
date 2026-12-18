<?php

namespace App\Actions\Auth;

use App\Enums\OtpPurpose;
use App\Models\User;

final class SendPasswordSetupCode
{
    public function __construct(private readonly EmailOtpService $otp) {}

    public function handle(User $user, bool $onlyOnce = false, bool $enforceCooldown = true): void
    {
        if ($onlyOnce && ($user->password_setup_sent_at !== null || $user->hasPassword())) {
            return;
        }

        $this->otp->send($user, OtpPurpose::PasswordSetup, $enforceCooldown);

        $user->forceFill(['password_setup_sent_at' => now()])->save();
    }
}
