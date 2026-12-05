<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('lets a user update their own profile', function () {
    $user = User::factory()->withProfile()->create([
        'username' => 'old_name',
    ]);

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->set('name', 'New Name')
        ->set('username', 'new_name')
        ->set('email', $user->email)
        ->set('preferredCurrency', 'USD')
        ->set('country', 'gh')
        ->set('headline', 'Builder')
        ->set('bio', 'I build small things.')
        ->set('links', [['label' => 'GitHub', 'url' => 'https://github.com/example']])
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertDispatched('toast');

    $user->refresh();

    expect($user->name)->toBe('New Name')
        ->and($user->username)->toBe('new_name')
        ->and($user->country)->toBe('GH')
        ->and($user->preferred_currency->value)->toBe('USD');

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'headline' => 'Builder',
    ]);
});

it('forbids updating another profile', function () {
    $owner = User::factory()->withProfile()->create();
    $other = User::factory()->create();

    expect(Gate::forUser($other)->allows('update', $owner->profile))->toBeFalse();
});

it('rejects a username already in use', function () {
    User::factory()->create(['username' => 'taken_name']);

    $user = User::factory()->withProfile()->create(['username' => 'my_name']);

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->set('username', 'taken_name')
        ->set('email', $user->email)
        ->set('name', $user->name)
        ->set('preferredCurrency', 'NGN')
        ->call('saveProfile')
        ->assertHasErrors('username');
});

it('updates the password with the current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->set('current_password', 'password')
        ->set('new_password', 'new-password-123')
        ->set('new_password_confirmation', 'new-password-123')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();
});

it('rejects a wrong current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->set('current_password', 'wrong-password')
        ->set('new_password', 'new-password-123')
        ->set('new_password_confirmation', 'new-password-123')
        ->call('updatePassword')
        ->assertHasErrors('current_password');
});
