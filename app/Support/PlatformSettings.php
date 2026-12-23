<?php

namespace App\Support;

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Support\Assets\AssetUrl;
use Illuminate\Support\Facades\Crypt;

final class PlatformSettings
{
    public const DISK = 'r2';

    public function name(): string
    {
        return (string) Setting::get(SettingKey::PlatformName, config('app.name'));
    }

    public function tagline(): string
    {
        return (string) Setting::get(SettingKey::PlatformTagline);
    }

    public function logoPath(): ?string
    {
        return $this->storedPath(SettingKey::PlatformLogoPath);
    }

    public function logoLightUrl(): string
    {
        return $this->storedUrl(SettingKey::PlatformLogoPath) ?? asset('brand/mark-light.svg');
    }

    public function logoDarkUrl(): string
    {
        return $this->storedUrl(SettingKey::PlatformLogoDarkPath)
            ?? $this->storedUrl(SettingKey::PlatformLogoPath)
            ?? asset('brand/mark-dark.svg');
    }

    /**
     * @param  int|string  $size  512, 192, 32, 180 or "maskable"
     */
    public function appIconUrl(int|string $size = 512): string
    {
        return match ((string) $size) {
            '192' => $this->storedUrl(SettingKey::PwaIcon192Path) ?? asset('icons/icon-192.png'),
            '32' => $this->storedUrl(SettingKey::Favicon32Path) ?? asset('icons/favicon-32.png'),
            '180', 'apple' => $this->storedUrl(SettingKey::AppleTouchIconPath) ?? asset('icons/apple-touch-icon.png'),
            'maskable' => $this->storedUrl(SettingKey::MaskableIconPath) ?? asset('icons/maskable-512.png'),
            default => $this->storedUrl(SettingKey::PwaIcon512Path) ?? asset('icons/icon-512.png'),
        };
    }

    public function appIconPath(string $size = '512'): ?string
    {
        $key = match ($size) {
            '192' => SettingKey::PwaIcon192Path,
            '32' => SettingKey::Favicon32Path,
            '180', 'apple' => SettingKey::AppleTouchIconPath,
            'maskable' => SettingKey::MaskableIconPath,
            default => SettingKey::PwaIcon512Path,
        };

        return $this->storedPath($key);
    }

    public function ogImageUrl(): string
    {
        return $this->appIconUrl(512);
    }

    public function contactEmail(): ?string
    {
        $email = Setting::get(SettingKey::ContactEmail);

        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public function googleLoginEnabled(): bool
    {
        return (bool) Setting::get(SettingKey::GoogleLoginEnabled, false);
    }

    public function flexPassMaxHours(): int
    {
        $stored = Setting::get(SettingKey::FlexPassMaxHours);
        $stored = is_numeric($stored) && (int) $stored > 0 ? (int) $stored : 192;
        $blocks = intdiv(max(24, $stored), 24);

        return max(24, $blocks * 24);
    }

    public function publicThemeToggle(): string
    {
        $value = Setting::get(SettingKey::PublicThemeToggle);

        return match ($value) {
            'lamp', 'bulb' => 'lamp',
            'celestial' => 'celestial',
            default => 'xmas',
        };
    }

    public function assistantName(): string
    {
        $name = trim((string) Setting::get(SettingKey::AssistantName));

        return $name !== '' ? $name : 'Beth';
    }

    public function assistantAvatarPath(): ?string
    {
        $path = Setting::get(SettingKey::AssistantAvatarPath);

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function assistantAvatarUrl(): string
    {
        $path = $this->assistantAvatarPath();

        return AssetUrl::url($path) ?? asset('images/beth-avatar.svg');
    }

    /**
     * Platform social links, including admin-named custom links.
     *
     * @return list<array{key: string, label: string, url: string}>
     */
    public function socialLinks(): array
    {
        $links = [
            ['key' => 'instagram', 'label' => 'Instagram', 'url' => $this->storedString(SettingKey::SocialInstagram)],
            ['key' => 'linkedin', 'label' => 'LinkedIn', 'url' => $this->storedString(SettingKey::SocialLinkedIn)],
            ['key' => 'x', 'label' => 'X', 'url' => $this->storedString(SettingKey::SocialX)],
            ['key' => 'youtube', 'label' => 'YouTube', 'url' => $this->storedString(SettingKey::SocialYouTube)],
            ['key' => 'tiktok', 'label' => 'TikTok', 'url' => $this->storedString(SettingKey::SocialTikTok)],
        ];

        $custom = Setting::get(SettingKey::SocialLinks);

        if (is_array($custom)) {
            foreach ($custom as $link) {
                if (! is_array($link)) {
                    continue;
                }

                $links[] = [
                    'key' => 'custom',
                    'label' => trim((string) ($link['label'] ?? '')),
                    'url' => trim((string) ($link['url'] ?? '')),
                ];
            }
        }

        return array_values(array_filter(
            $links,
            fn (array $link): bool => $link['label'] !== '' && $link['url'] !== '',
        ));
    }

    public function authArtLightUrl(): ?string
    {
        return AssetUrl::url($this->storedPath(SettingKey::AuthArtLightPath));
    }

    public function authArtDarkUrl(): ?string
    {
        return AssetUrl::url($this->storedPath(SettingKey::AuthArtDarkPath));
    }

    public function aiProvider(): string
    {
        return $this->storedString(SettingKey::AiProvider)
            ?: (string) config('ai.default', 'openai-compatible');
    }

    public function aiModel(): string
    {
        return $this->storedString(SettingKey::AiModel)
            ?: (string) (config('ai.model') ?? '');
    }

    public function aiBaseUrl(): string
    {
        return $this->storedString(SettingKey::AiBaseUrl)
            ?: (string) (config('ai.providers.openai-compatible.url') ?? '');
    }

    public function aiApiKey(): string
    {
        $stored = Setting::get(SettingKey::AiApiKey);

        if (is_string($stored) && $stored !== '') {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
                // An unreadable stored key falls back to the environment.
            }
        }

        return (string) (config('ai.providers.openai-compatible.key') ?? '');
    }

    /**
     * Apply the database AI settings to the SDK config for this request.
     */
    public function applyAiConfig(): void
    {
        $overrides = [];

        $provider = $this->aiProvider();
        $model = $this->aiModel();
        $baseUrl = $this->aiBaseUrl();
        $apiKey = $this->aiApiKey();

        if ($provider !== '') {
            $overrides['ai.default'] = $provider;
        }

        if ($model !== '') {
            $overrides['ai.model'] = $model;
        }

        if ($baseUrl !== '') {
            $overrides['ai.providers.openai-compatible.url'] = $baseUrl;
        }

        if ($apiKey !== '') {
            $overrides['ai.providers.openai-compatible.key'] = $apiKey;
        }

        if ($overrides !== []) {
            config($overrides);
        }
    }

    private function storedString(SettingKey $key): string
    {
        $value = Setting::get($key);

        return is_string($value) ? trim($value) : '';
    }

    private function storedPath(SettingKey $key): ?string
    {
        $path = Setting::get($key);

        return is_string($path) && $path !== '' ? $path : null;
    }

    private function storedUrl(SettingKey $key): ?string
    {
        return AssetUrl::url($this->storedPath($key));
    }
}
