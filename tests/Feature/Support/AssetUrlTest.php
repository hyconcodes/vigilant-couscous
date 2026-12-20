<?php

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Support\Assets\AssetUrl;
use App\Support\PlatformSettings;

it('builds asset urls from the configured cdn base', function () {
    config(['filesystems.disks.r2.url' => 'https://cdn.example.com/']);

    expect(AssetUrl::url('covers/a.jpg'))->toBe('https://cdn.example.com/covers/a.jpg')
        ->and(AssetUrl::url('/covers/a.jpg'))->toBe('https://cdn.example.com/covers/a.jpg')
        ->and(AssetUrl::url(null))->toBeNull();
});

it('uses the cdn base for stored platform and assistant images', function () {
    config(['filesystems.disks.r2.url' => 'https://cdn.example.com']);

    Setting::set(SettingKey::AssistantAvatarPath, 'assistant/beth.png');

    expect(app(PlatformSettings::class)->assistantAvatarUrl())
        ->toBe('https://cdn.example.com/assistant/beth.png');
});
