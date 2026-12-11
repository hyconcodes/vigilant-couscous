<?php

namespace App\Enums;

enum SettingKey: string
{
    case PlatformName = 'platform_name';
    case PlatformTagline = 'platform_tagline';
    case PlatformLogoPath = 'platform_logo_path';
    case ContactEmail = 'contact_email';
    case FreePreviewsPerBuild = 'free_previews_per_build';
    case DayPassReminderHours = 'day_pass_reminder_hours';
    case WeekPassReminderHours = 'week_pass_reminder_hours';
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
            self::FreePreviewsPerBuild => 'Free-preview Steps per Build',
            self::DayPassReminderHours => 'Day Pass reminder (hours before end)',
            self::WeekPassReminderHours => 'Week Pass reminder (hours before end)',
            self::AssistantName => 'Learning companion name',
            self::AssistantAvatarPath => 'Learning companion avatar',
            self::AiDailyBuildQuota => 'Daily learner AI Build quota',
            self::AiDailyAssistQuota => 'Daily publisher AI assist quota',
        };
    }

    public function default(): mixed
    {
        return match ($this) {
            self::PlatformName => 'Praxcamp',
            self::PlatformTagline => 'Learn tech from zero.',
            self::PlatformLogoPath => null,
            self::ContactEmail => 'hello@praxcamp.app',
            self::FreePreviewsPerBuild => 2,
            self::DayPassReminderHours => 2,
            self::WeekPassReminderHours => 24,
            self::AssistantName => 'Beth',
            self::AssistantAvatarPath => null,
            self::AiDailyBuildQuota => 3,
            self::AiDailyAssistQuota => 10,
        };
    }

    public function isMoney(): bool
    {
        return false;
    }

    public function currency(): ?Currency
    {
        return null;
    }

    /**
     * @return list<self>
     */
    public static function editable(): array
    {
        return self::cases();
    }
}
