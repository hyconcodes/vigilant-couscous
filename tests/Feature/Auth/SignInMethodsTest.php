<?php

use App\Models\SocialAccount;
use App\Models\User;
use App\Notifications\CreatePasswordNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
});

it('shows connected Google and password states in settings', function () {
    $user = User::factory()->create(['password' => null, 'password_set_at' => null]);
    SocialAccount::factory()->for($user)->create(['provider' => 'google', 'email' => 'ada@example.com']);

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->assertSee('Sign-in methods')
        ->assertSee('ada@example.com')
        ->assertSee('Create a password')
        ->assertSee('Not set');
});

it('does not disconnect the only sign-in method', function () {
    $user = User::factory()->create(['password' => null, 'password_set_at' => null]);
    SocialAccount::factory()->for($user)->create(['provider' => 'google']);

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->call('disconnectGoogle')
        ->assertDispatched('toast');

    expect($user->fresh()->socialAccounts()->where('provider', 'google')->exists())->toBeTrue();
});

it('disconnects Google when a password is set', function () {
    $user = User::factory()->create();
    SocialAccount::factory()->for($user)->create(['provider' => 'google']);

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->call('disconnectGoogle')
        ->assertDispatched('toast');

    expect($user->fresh()->socialAccounts()->where('provider', 'google')->exists())->toBeFalse();
});

it('sends a password setup link from settings', function () {
    $user = User::factory()->create(['password' => null, 'password_set_at' => null]);
    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->call('createPassword')
        ->assertDispatched('toast');

    Notification::assertSentTo($user, CreatePasswordNotification::class);
});
