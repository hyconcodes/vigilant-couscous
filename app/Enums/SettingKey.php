<?php

namespace App\Enums;

enum SettingKey: string
{
    case PlatformName = 'platform_name';
    case PlatformTagline = 'platform_tagline';
    case PlatformLogoPath = 'platform_logo_path';
    case PlatformLogoDarkPath = 'platform_logo_dark_path';
    case PwaIcon512Path = 'pwa_icon_512_path';
    case PwaIcon192Path = 'pwa_icon_192_path';
    case Favicon32Path = 'favicon_32_path';
    case AppleTouchIconPath = 'apple_touch_icon_path';
    case MaskableIconPath = 'maskable_icon_path';
    case ContactEmail = 'contact_email';
    case PublicThemeToggle = 'public_theme_toggle';
    case GoogleLoginEnabled = 'google_login_enabled';
    case FreePreviewsPerBuild = 'free_previews_per_build';
    case DayPassReminderHours = 'day_pass_reminder_hours';
    case WeekPassReminderHours = 'week_pass_reminder_hours';
    case FlexPassMaxHours = 'flex_pass_max_hours';
    case AssistantName = 'assistant_name';
    case AssistantAvatarPath = 'assistant_avatar_path';
    case SocialInstagram = 'social_instagram';
    case SocialLinkedIn = 'social_linkedin';
    case SocialX = 'social_x';
    case SocialYouTube = 'social_youtube';
    case SocialTikTok = 'social_tiktok';
    case SocialLinks = 'social_links';
    case AuthArtLightPath = 'auth_art_light_path';
    case AuthArtDarkPath = 'auth_art_dark_path';
    case AiProvider = 'ai_provider';
    case AiModel = 'ai_model';
    case AiBaseUrl = 'ai_base_url';
    case AiApiKey = 'ai_api_key';
    case AiDailyBuildQuota = 'ai_daily_build_quota';
    case AiDailyAssistQuota = 'ai_daily_assist_quota';

    public function label(): string
    {
        return match ($this) {
            self::PlatformName => 'Platform name',
            self::PlatformTagline => 'Tagline',
            self::PlatformLogoPath => 'Logo (light)',
            self::PlatformLogoDarkPath => 'Logo (dark)',
            self::PwaIcon512Path => 'PWA icon (512)',
            self::PwaIcon192Path => 'PWA icon (192)',
            self::Favicon32Path => 'Favicon (32)',
            self::AppleTouchIconPath => 'Apple touch icon',
            self::MaskableIconPath => 'Maskable icon (512)',
            self::ContactEmail => 'Contact email',
            self::PublicThemeToggle => 'Public theme toggle',
            self::GoogleLoginEnabled => 'Allow Google sign-in',
            self::FreePreviewsPerBuild => 'Free-preview Steps per Build',
            self::DayPassReminderHours => 'Day Pass reminder (hours before end)',
            self::WeekPassReminderHours => 'Week Pass reminder (hours before end)',
            self::FlexPassMaxHours => 'Flex Pass maximum hours',
            self::AssistantName => 'Learning companion name',
            self::AssistantAvatarPath => 'Learning companion avatar',
            self::SocialInstagram => 'Instagram URL',
            self::SocialLinkedIn => 'LinkedIn URL',
            self::SocialX => 'X URL',
            self::SocialYouTube => 'YouTube URL',
            self::SocialTikTok => 'TikTok URL',
            self::SocialLinks => 'Custom social links',
            self::AuthArtLightPath => 'Auth artwork (light)',
            self::AuthArtDarkPath => 'Auth artwork (dark)',
            self::AiProvider => 'AI provider',
            self::AiModel => 'AI model',
            self::AiBaseUrl => 'AI base URL',
            self::AiApiKey => 'AI API key',
            self::AiDailyBuildQuota => 'Daily learner AI Build quota',
            self::AiDailyAssistQuota => 'Daily publisher AI assist quota',
        };
    }

    public function default(): mixed
    {
        return match ($this) {
            self::PlatformName => 'Praxcamp',
            self::PlatformTagline => 'Start from zero. Learn by building',
            self::PlatformLogoPath => null,
            self::PlatformLogoDarkPath => null,
            self::PwaIcon512Path => null,
            self::PwaIcon192Path => null,
            self::Favicon32Path => null,
            self::AppleTouchIconPath => null,
            self::MaskableIconPath => null,
            self::ContactEmail => 'hello@praxcamp.com',
            self::PublicThemeToggle => 'xmas',
            self::GoogleLoginEnabled => false,
            self::FreePreviewsPerBuild => 2,
            self::DayPassReminderHours => 2,
            self::WeekPassReminderHours => 24,
            self::FlexPassMaxHours => 192,
            self::AssistantName => 'Beth',
            self::AssistantAvatarPath => null,
            self::SocialInstagram => null,
            self::SocialLinkedIn => null,
            self::SocialX => null,
            self::SocialYouTube => null,
            self::SocialTikTok => null,
            self::SocialLinks => [],
            self::AuthArtLightPath => null,
            self::AuthArtDarkPath => null,
            self::AiProvider => null,
            self::AiModel => null,
            self::AiBaseUrl => null,
            self::AiApiKey => null,
            self::AiDailyBuildQuota => 3,
            self::AiDailyAssistQuota => 10,
        };
    }

    public function isMoney(): bool
    {
        return false;
    }

    public function isSecret(): bool
    {
        return $this === self::AiApiKey;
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
