<?php

use App\Enums\SettingKey;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('lets a superadmin update settings and logs the change', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('platformName', 'Praxcamp Labs')
        ->set('platformTagline', 'Build it, then prove it.')
        ->set('contactEmail', 'hello@praxcamp.app')
        ->set('assistantName', 'Ava')
        ->set('freePreviewsPerBuild', '2')
        ->set('dayPassReminderHours', '2')
        ->set('weekPassReminderHours', '24')
        ->set('aiDailyBuildQuota', '3')
        ->set('aiDailyAssistQuota', '5')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::PlatformName))->toBe('Praxcamp Labs')
        ->and(Setting::get(SettingKey::FreePreviewsPerBuild))->toBe(2)
        ->and(Setting::get(SettingKey::DayPassReminderHours))->toBe(2)
        ->and(Setting::get(SettingKey::WeekPassReminderHours))->toBe(24)
        ->and(Setting::get(SettingKey::AiDailyBuildQuota))->toBe(3)
        ->and(Setting::get(SettingKey::AssistantName))->toBe('Ava');

    expect(AuditLog::query()->where('action', 'settings.updated')->exists())->toBeTrue();
});

it('uploads and resets the assistant avatar', function () {
    Storage::fake('r2');

    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('assistantName', 'Ava')
        ->set('assistantAvatar', UploadedFile::fake()->image('ava.gif'))
        ->call('save')
        ->assertHasNoErrors();

    $path = Setting::get(SettingKey::AssistantAvatarPath);

    expect($path)->not->toBeNull()
        ->and(Storage::disk('r2')->exists($path))->toBeTrue()
        ->and(app(PlatformSettings::class)->assistantName())->toBe('Ava');

    Livewire::test('pages::admin.settings.index')
        ->call('removeAssistantAvatar')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::AssistantAvatarPath))->toBeNull()
        ->and(Storage::disk('r2')->exists($path))->toBeFalse();
});

it('rejects an out-of-range free preview cap', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('freePreviewsPerBuild', '999')
        ->call('save')
        ->assertHasErrors('freePreviewsPerBuild');
});

it('lets a superadmin choose the public theme toggle style', function () {
    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->assertSet('publicThemeToggle', 'xmas')
        ->set('publicThemeToggle', 'lamp')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::PublicThemeToggle))->toBe('lamp')
        ->and(app(PlatformSettings::class)->publicThemeToggle())->toBe('lamp');

    Livewire::test('pages::admin.settings.index')
        ->set('publicThemeToggle', 'celestial')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::PublicThemeToggle))->toBe('celestial')
        ->and(app(PlatformSettings::class)->publicThemeToggle())->toBe('celestial');
});

it('forbids non-superadmins from settings', function () {
    $learner = User::factory()->create();

    expect(Gate::forUser($learner)->allows('viewAny', Setting::class))->toBeFalse()
        ->and(Gate::forUser($learner)->allows('update', Setting::class))->toBeFalse();
});

it('saves fixed and custom social links', function () {
    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('socialInstagram', 'https://instagram.com/praxcamp')
        ->set('socialLinks', [
            ['label' => 'Substack', 'url' => 'https://example.com/substack'],
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::SocialInstagram))->toBe('https://instagram.com/praxcamp')
        ->and(Setting::get(SettingKey::SocialLinks))->toBe([
            ['label' => 'Substack', 'url' => 'https://example.com/substack'],
        ]);

    $links = app(PlatformSettings::class)->socialLinks();

    expect($links)->toHaveCount(2)
        ->and($links[0]['label'])->toBe('Instagram')
        ->and($links[1]['label'])->toBe('Substack');
});
