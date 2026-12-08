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
        ->set('platformName', 'Praxmind Labs')
        ->set('platformTagline', 'Build it, then prove it.')
        ->set('contactEmail', 'hello@praxmind.app')
        ->set('assistantName', 'Ava')
        ->set('commissionBps', '1500')
        ->set('holdDays', '7')
        ->set('minWithdrawalNgn', '5,000')
        ->set('minWithdrawalUsd', '10.50')
        ->set('aiDailyBuildQuota', '3')
        ->set('aiDailyAssistQuota', '5')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::PlatformName))->toBe('Praxmind Labs')
        ->and(Setting::get(SettingKey::CommissionBps))->toBe(1500)
        ->and(Setting::get(SettingKey::HoldDays))->toBe(7)
        ->and(Setting::get(SettingKey::MinWithdrawalNgn))->toBe(500000)
        ->and(Setting::get(SettingKey::MinWithdrawalUsd))->toBe(1050)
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

it('rejects malformed money values', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('minWithdrawalNgn', '5.999')
        ->call('save')
        ->assertHasErrors('minWithdrawalNgn');
});

it('forbids non-superadmins from settings', function () {
    $learner = User::factory()->create();

    expect(Gate::forUser($learner)->allows('viewAny', Setting::class))->toBeFalse()
        ->and(Gate::forUser($learner)->allows('update', Setting::class))->toBeFalse();
});
