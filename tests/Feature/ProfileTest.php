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
        ->set('country', 'GH')
        ->set('headline', 'Builder')
        ->set('bio', 'I build small things.')
        ->set('links', [['label' => 'GitHub', 'url' => 'https://github.com/example']])
        ->call('saveProfile')
        ->assertHasNoErrors()
        ->assertDispatched('toast');

    $user->refresh();

    expect($user->name)->toBe('New Name')
        ->and($user->username)->toBe('new_name')
        ->and($user->country)->toBe('GH');

    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'headline' => 'Builder',
    ]);
});

it('shows the country flag with an avatar and nothing when country is missing', function () {
    $withCountry = User::factory()->create(['country' => 'NG']);
    $withoutCountry = User::factory()->create(['country' => null]);

    $this->blade('<x-ui.avatar :user="$user" />', ['user' => $withCountry])
        ->assertSee('/flags/4x3/ng.svg', false)
        ->assertSee('Nigeria flag');

    $this->blade('<x-ui.avatar :user="$user" />', ['user' => $withoutCountry])
        ->assertDontSee('/flags/4x3/', false);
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
        ->call('saveProfile')
        ->assertHasErrors('username');
});

it('allows a username change only once', function () {
    $user = User::factory()->withProfile()->create([
        'username' => 'first_name',
        'username_changed_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::settings.index')
        ->set('name', $user->name)
        ->set('email', $user->email)
        ->set('country', 'NG')
        ->set('username', 'second_name')
        ->call('saveProfile')
        ->assertHasNoErrors();

    expect($user->fresh()->username)->toBe('second_name')
        ->and($user->fresh()->username_changed_at)->not->toBeNull();

    Livewire::test('pages::settings.index')
        ->set('name', $user->name)
        ->set('email', $user->email)
        ->set('country', 'NG')
        ->set('username', 'third_name')
        ->call('saveProfile')
        ->assertHasErrors('username');

    expect($user->fresh()->username)->toBe('second_name');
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
