<?php

use App\Contracts\HasAccess;
use App\Enums\AccessType;
use App\Enums\SettingKey;
use App\Models\Build;
use App\Models\Pass;
use App\Models\Setting;
use App\Models\Step;
use App\Models\User;

it('lets anyone open free content and staff open everything', function () {
    $gate = app(HasAccess::class);
    $learner = User::factory()->create();
    $admin = User::factory()->superadmin()->create();
    $free = Build::factory()->create(['access' => AccessType::Free]);
    $passOnly = Build::factory()->create(['access' => AccessType::Pass]);

    expect($gate->canAccessContent($learner, $free))->toBeTrue()
        ->and($gate->canAccessContent($learner, $passOnly))->toBeFalse()
        ->and($gate->canAccessContent($admin, $passOnly))->toBeTrue();
});

it('lets an owner open their own pass-only content', function () {
    $owner = User::factory()->mentor()->create();
    $build = Build::factory()->for($owner, 'owner')->create(['access' => AccessType::Pass]);

    expect(app(HasAccess::class)->canAccessContent($owner, $build))->toBeTrue();
});

it('lets a learner with an active pass open pass-only content', function () {
    $learner = User::factory()->create();
    $build = Build::factory()->published()->passOnly()->create();

    Pass::factory()->for($learner)->create([
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(2),
    ]);

    expect(app(HasAccess::class)->canAccessContent($learner->fresh(), $build))->toBeTrue();
});

it('does not let expired or revoked passes open content', function () {
    $build = Build::factory()->published()->passOnly()->create();

    $expired = User::factory()->create();
    Pass::factory()->for($expired)->expired()->create();

    $revoked = User::factory()->create();
    Pass::factory()->for($revoked)->revoked()->create([
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
    ]);

    expect(app(HasAccess::class)->canAccessContent($expired->fresh(), $build))->toBeFalse()
        ->and(app(HasAccess::class)->canAccessContent($revoked->fresh(), $build))->toBeFalse();
});

it('opens free-preview Steps up to the configured cap', function () {
    Setting::set(SettingKey::FreePreviewsPerBuild, 1);

    $learner = User::factory()->create();
    $build = Build::factory()->published()->passOnly()->create();

    $first = Step::factory()->for($build)->create(['position' => 1, 'is_free_preview' => true]);
    $second = Step::factory()->for($build)->create(['position' => 2, 'is_free_preview' => true]);
    $third = Step::factory()->for($build)->create(['position' => 3, 'is_free_preview' => false]);

    $gate = app(HasAccess::class);

    expect($gate->canAccessStep($learner, $first))->toBeTrue()
        ->and($gate->canAccessStep($learner, $second))->toBeFalse()
        ->and($gate->canAccessStep($learner, $third))->toBeFalse();
});

it('opens every Step of a free Build', function () {
    $learner = User::factory()->create();
    $build = Build::factory()->published()->create(['access' => AccessType::Free]);
    $step = Step::factory()->for($build)->create(['position' => 1]);

    expect(app(HasAccess::class)->canAccessStep($learner, $step))->toBeTrue();
});
