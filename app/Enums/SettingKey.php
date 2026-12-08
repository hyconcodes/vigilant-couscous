<?php

namespace App\Enums;

enum SettingKey: string
{
    case PlatformName = 'platform_name';
    case PlatformTagline = 'platform_tagline';
    case PlatformLogoPath = 'platform_logo_path';
    case ContactEmail = 'contact_email';
    case CommissionBps = 'commission_bps';
    case HoldDays = 'hold_days';
    case MinWithdrawalNgn = 'min_withdrawal_ngn';
    case MinWithdrawalUsd = 'min_withdrawal_usd';
    case AssistantName = 'assistant_name';
    case AssistantAvatarPath = 'assistant_avatar_path';
    case AiDailyBuildQuota = 'ai_daily_build_quota';
    case AiDailyAssistQuota = 'ai_daily_assist_quota';

    public function label(): string
    {
        return match ($this) {
            self::PlatformName => 'Platform name',
            self::PlatformTagline => 'Tagline',
            self::PlatformLogoPath => 'Logo',
            self::ContactEmail => 'Contact email',
            self::CommissionBps => 'Commission (basis points)',
            self::HoldDays => 'Hold period (days)',
            self::MinWithdrawalNgn => 'Minimum withdrawal (NGN)',
            self::MinWithdrawalUsd => 'Minimum withdrawal (USD)',
            self::AssistantName => 'Learning companion name',
            self::AssistantAvatarPath => 'Learning companion avatar',
            self::AiDailyBuildQuota => 'Daily learner AI Build quota',
            self::AiDailyAssistQuota => 'Daily publisher AI assist quota',
        };
    }

    public function default(): mixed
    {
        return match ($this) {
            self::PlatformName => 'Praxmind',
            self::PlatformTagline => 'Learn tech by building real things.',
            self::PlatformLogoPath => null,
            self::ContactEmail => 'hello@praxmind.app',
            self::CommissionBps => 1500,
            self::HoldDays => 0,
            self::MinWithdrawalNgn,
            self::MinWithdrawalUsd => null,
            self::AssistantName => 'Beth',
            self::AssistantAvatarPath => null,
            self::AiDailyBuildQuota => 3,
            self::AiDailyAssistQuota => 10,
        };
    }

    public function isMoney(): bool
    {
        return in_array($this, [self::MinWithdrawalNgn, self::MinWithdrawalUsd], true);
    }

    public function currency(): ?Currency
    {
        return match ($this) {
            self::MinWithdrawalNgn => Currency::Ngn,
            self::MinWithdrawalUsd => Currency::Usd,
            default => null,
        };
    }

    /**
     * @return list<self>
     */
    public static function editable(): array
    {
        return self::cases();
    }
}
