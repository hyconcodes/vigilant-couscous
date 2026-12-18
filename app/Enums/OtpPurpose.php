<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case EmailVerification = 'email_verification';
    case PasswordReset = 'password_reset';
    case PasswordSetup = 'password_setup';

    public function label(): string
    {
        return match ($this) {
            self::EmailVerification => 'Verify your email',
            self::PasswordReset => 'Reset your password',
            self::PasswordSetup => 'Create a password',
        };
    }

    public function subject(): string
    {
        return match ($this) {
            self::EmailVerification => 'Your Praxcamp verification code',
            self::PasswordReset => 'Your Praxcamp password reset code',
            self::PasswordSetup => 'Your Praxcamp password setup code',
        };
    }

    public function intro(): string
    {
        return match ($this) {
            self::EmailVerification => 'Use this code to verify your email and finish setting up your account.',
            self::PasswordReset => 'Use this code to choose a new password for your account.',
            self::PasswordSetup => 'Use this code to add a password to your account. You can still use Google to sign in.',
        };
    }
}
