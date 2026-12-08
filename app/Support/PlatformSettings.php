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
        $path = Setting::get(SettingKey::PlatformLogoPath);

        return is_string($path) && $path !== '' ? $path : null;
    }

    public function logoUrl(): ?string
    {
        $path = $this->logoPath();

        if (! $path) {
            return null;
        }

        try {
            return Storage::disk(self::DISK)->url($path);
        } catch (\Throwable) {
            return null;
        }
    }

    public function contactEmail(): ?string
    {
        $email = Setting::get(SettingKey::ContactEmail);

        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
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
}
