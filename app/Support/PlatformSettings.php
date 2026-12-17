<?php

namespace App\Support;

use App\Enums\SettingKey;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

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

        if (! $path) {
            return asset('images/beth-avatar.svg');
        }

        try {
            return Storage::disk(self::DISK)->url($path);
        } catch (\Throwable) {
            return asset('images/beth-avatar.svg');
        }
    }

    private function storedPath(SettingKey $key): ?string
    {
        $path = Setting::get($key);

        return is_string($path) && $path !== '' ? $path : null;
    }

    private function storedUrl(SettingKey $key): ?string
    {
        $path = $this->storedPath($key);

        if (! $path) {
            return null;
        }

        try {
            return Storage::disk(self::DISK)->url($path);
        } catch (\Throwable) {
            return null;
        }
    }
}
