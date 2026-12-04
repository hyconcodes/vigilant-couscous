<?php

use App\Enums\SettingKey;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('lets a superadmin update settings and logs the change', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('platformName', 'Praxmind Labs')
        ->set('platformTagline', 'Build it, then prove it.')
        ->set('contactEmail', 'hello@praxmind.app')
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
        ->and(Setting::get(SettingKey::AiDailyBuildQuota))->toBe(3);

    expect(AuditLog::query()->where('action', 'settings.updated')->exists())->toBeTrue();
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
