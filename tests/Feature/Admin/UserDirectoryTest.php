<?php

use App\Enums\Role;
use App\Models\SocialAccount;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('forbids learners from the people directory', function () {
    $learner = User::factory()->create(['role' => Role::Learner]);

    $this->actingAs($learner)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($learner)->get(route('admin.users.show', $learner->id))->assertForbidden();
});

it('lists people with sign-in method and verification state', function () {
    $admin = User::factory()->superadmin()->create();
    $verified = User::factory()->create(['name' => 'Amaka Obi', 'role' => Role::Learner]);
    $unverified = User::factory()->unverified()->create(['name' => 'Tobi Ade', 'role' => Role::Mentor]);

    SocialAccount::factory()->create([
        'user_id' => $verified->id,
        'provider' => 'google',
        'provider_user_id' => 'google-1',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Amaka Obi')
        ->assertSee('Tobi Ade')
        ->assertSee('Google and password')
        ->assertSee('Mentor')
        ->assertSee('Unverified');
});

it('filters by unverified accounts', function () {
    $admin = User::factory()->superadmin()->create();
    User::factory()->create(['name' => 'Verified Person']);
    User::factory()->unverified()->create(['name' => 'Waiting Person']);

    Livewire::actingAs($admin)
        ->test('pages::admin.users.index')
        ->set('status', 'unverified')
        ->assertSee('Waiting Person')
        ->assertDontSee('Verified Person');
});

it('resends a verification code to an unverified account', function () {
    Notification::fake();

    $admin = User::factory()->superadmin()->create();
    $user = User::factory()->unverified()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.users.show', ['userId' => $user->id])
        ->call('resendVerification')
        ->assertHasNoErrors();

    Notification::assertSentTo($user, EmailOtpNotification::class);
});

it('bans and unbans an account', function () {
    $admin = User::factory()->superadmin()->create();
    $user = User::factory()->create(['role' => Role::Learner]);

    Livewire::actingAs($admin)
        ->test('pages::admin.users.show', ['userId' => $user->id])
        ->set('banReason', 'Spamming the community')
        ->call('ban')
        ->assertHasNoErrors();

    expect($user->fresh()->isBanned())->toBeTrue()
        ->and($user->fresh()->banned_reason)->toBe('Spamming the community');

    Livewire::actingAs($admin)
        ->test('pages::admin.users.show', ['userId' => $user->id])
        ->call('unban')
        ->assertHasNoErrors();

    expect($user->fresh()->isBanned())->toBeFalse();
});

it('refuses to ban a superadmin', function () {
    $admin = User::factory()->superadmin()->create();
    $other = User::factory()->superadmin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.users.show', ['userId' => $other->id])
        ->set('banReason', 'Testing')
        ->call('ban');

    expect($other->fresh()->isBanned())->toBeFalse();
});

it('soft deletes and restores an account', function () {
    $admin = User::factory()->superadmin()->create();
    $user = User::factory()->create(['role' => Role::Learner]);

    Livewire::actingAs($admin)
        ->test('pages::admin.users.show', ['userId' => $user->id])
        ->set('deleteReason', 'Asked us to remove it')
        ->call('softDelete');

    $this->assertSoftDeleted('users', ['id' => $user->id]);

    Livewire::actingAs($admin)
        ->test('pages::admin.users.index')
        ->set('status', 'deleted')
        ->assertSee($user->name);

    Livewire::actingAs($admin)
        ->test('pages::admin.users.show', ['userId' => $user->id])
        ->call('restoreAccount');

    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
});

it('refuses to delete your own account', function () {
    $admin = User::factory()->superadmin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.users.show', ['userId' => $admin->id])
        ->call('softDelete');

    $this->assertNotSoftDeleted('users', ['id' => $admin->id]);
});
