<?php

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('serves a manifest with the default PWA icons', function () {
    $response = $this->get('/manifest.webmanifest');

    $response->assertOk();

    $icons = $response->json('icons');

    expect($icons)->toHaveCount(3)
        ->and($icons[0]['src'])->toContain('/icons/icon-192.png')
        ->and($icons[1]['src'])->toContain('/icons/icon-512.png')
        ->and($icons[2]['src'])->toContain('/icons/maskable-512.png')
        ->and($icons[2]['purpose'])->toBe('maskable');
});

it('uses the brand mark and favicon in the app shell', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('/brand/mark-light.svg', false)
        ->assertSee('/brand/mark-dark.svg', false)
        ->assertSee('/icons/favicon-32.png', false)
        ->assertSee('/icons/apple-touch-icon.png', false);
});

it('lets a superadmin upload light and dark logos and a square app icon', function () {
    Storage::fake('r2');

    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('logoLight', UploadedFile::fake()->image('light.png', 640, 160))
        ->set('logoDark', UploadedFile::fake()->image('dark.png', 640, 160))
        ->set('appIcon', UploadedFile::fake()->image('icon.png', 512, 512))
        ->call('save')
        ->assertHasNoErrors();

    $settings = app(PlatformSettings::class);
    $generatedKeys = [
        SettingKey::PwaIcon512Path,
        SettingKey::PwaIcon192Path,
        SettingKey::Favicon32Path,
        SettingKey::AppleTouchIconPath,
        SettingKey::MaskableIconPath,
    ];

    expect($settings->logoLightUrl())->not->toBe(asset('brand/mark-light.svg'))
        ->and($settings->logoDarkUrl())->not->toBe(asset('brand/mark-dark.svg'));

    foreach ($generatedKeys as $key) {
        $path = Setting::get($key);

        expect($path)->not->toBeNull()
            ->and(Storage::disk('r2')->exists((string) $path))->toBeTrue();
    }

    $manifest = $this->get('/manifest.webmanifest')->json('icons');

    expect($manifest[0]['src'])->toContain('icon-192')
        ->and($manifest[1]['src'])->toContain('icon-512')
        ->and($manifest[2]['src'])->toContain('maskable');
});

it('rejects a non-square app icon', function () {
    Storage::fake('r2');

    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('appIcon', UploadedFile::fake()->image('wide.png', 640, 320))
        ->call('save')
        ->assertHasErrors('appIcon');
});

it('resets uploaded branding to the defaults', function () {
    Storage::fake('r2');

    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('logoLight', UploadedFile::fake()->image('light.png', 640, 160))
        ->set('logoDark', UploadedFile::fake()->image('dark.png', 640, 160))
        ->set('appIcon', UploadedFile::fake()->image('icon.png', 512, 512))
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test('pages::admin.settings.index')
        ->call('removeLogo')
        ->call('removeLogoDark')
        ->call('removeAppIcon')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::PlatformLogoPath))->toBeNull()
        ->and(Setting::get(SettingKey::PlatformLogoDarkPath))->toBeNull()
        ->and(Setting::get(SettingKey::PwaIcon512Path))->toBeNull()
        ->and(Setting::get(SettingKey::MaskableIconPath))->toBeNull();
});
