<?php

namespace Tests\Support;

use App\Enums\OtpPurpose;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

final class Otp
{
    public static function codeFor(User $user, OtpPurpose $purpose): string
    {
        $notification = Notification::sent($user, EmailOtpNotification::class)
            ->filter(fn (EmailOtpNotification $notification): bool => $notification->purpose === $purpose)
            ->last();

        if (! $notification instanceof EmailOtpNotification) {
            throw new RuntimeException('No OTP notification was sent for '.$purpose->value.'.');
        }

        return $notification->code;
    }
}
