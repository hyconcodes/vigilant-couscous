<?php

namespace App\Actions\Auth;

use App\Enums\OtpPurpose;
use App\Models\EmailOtp;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Support\Http\RateLimit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class EmailOtpService
{
    public const EXPIRES_MINUTES = 10;

    public const RESEND_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    public function send(User $user, OtpPurpose $purpose, bool $enforceCooldown = true): string
    {
        if ($enforceCooldown) {
            $ip = (string) request()->ip();

            if (($seconds = RateLimit::remaining('otp_send', $ip)) !== null) {
                throw ValidationException::withMessages([
                    'code' => 'Too many codes requested. Try again in '.$seconds.' seconds.',
                ]);
            }

            RateLimit::hit('otp_send', $ip);
        }

        $latest = EmailOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if ($enforceCooldown && $latest?->created_at) {
            $availableAt = $latest->created_at->copy()->addSeconds(self::RESEND_SECONDS);

            if ($availableAt->isFuture()) {
                $seconds = max(1, (int) ceil(now()->diffInSeconds($availableAt, false)));

                throw ValidationException::withMessages([
                    'code' => 'Wait '.$seconds.' seconds before requesting another code.',
                ]);
            }
        }

        EmailOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $code = (string) random_int(100000, 999999);

        EmailOtp::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
            'attempts' => 0,
        ]);

        $user->notify(new EmailOtpNotification($purpose, $code));

        return $code;
    }

    public function verify(User $user, OtpPurpose $purpose, string $code): void
    {
        $ip = (string) request()->ip();

        if (($seconds = RateLimit::remaining('otp_verify', $ip)) !== null) {
            throw ValidationException::withMessages([
                'code' => 'Too many code attempts. Try again in '.$seconds.' seconds.',
            ]);
        }

        RateLimit::hit('otp_verify', $ip);

        $otp = EmailOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->isExpired()) {
            throw ValidationException::withMessages([
                'code' => 'That code has expired. Request a new one.',
            ]);
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            $otp->forceFill(['consumed_at' => now()])->save();

            throw ValidationException::withMessages([
                'code' => 'Too many attempts. Request a new code.',
            ]);
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');

            throw ValidationException::withMessages([
                'code' => 'That code is not correct.',
            ]);
        }

        $otp->forceFill([
            'consumed_at' => now(),
            'attempts' => 0,
        ])->save();
    }
}
