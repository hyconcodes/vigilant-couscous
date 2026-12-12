<?php

use App\Enums\Currency;
use App\Enums\Role;
use App\Models\User;
use Livewire\Livewire;

it('does not ask for currency or country at registration', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertDontSee('Preferred currency')
        ->assertDontSee('Two-letter code');
});

it('registers a learner and creates a profile', function () {
    Livewire::test('pages::auth.register')
        ->set('name', 'Amaka Obi')
        ->set('username', 'amaka_obi')
        ->set('email', 'amaka@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('me'));

    $user = User::query()->where('email', 'amaka@example.com')->firstOrFail();

    expect($user->role)->toBe(Role::Learner)
        ->and($user->username)->toBe('amaka_obi')
        ->and($user->country)->toBeNull()
        ->and($user->preferred_currency)->toBe(Currency::Ngn)
        ->and($user->profile)->not->toBeNull();

    $this->assertAuthenticatedAs($user);
});

it('rejects duplicate usernames and emails', function () {
    User::factory()->create([
        'username' => 'taken_name',
        'email' => 'taken@example.com',
    ]);

    Livewire::test('pages::auth.register')
        ->set('name', 'Tobi Ade')
        ->set('username', 'taken_name')
        ->set('email', 'taken@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasErrors(['username', 'email']);
});

it('rejects a reserved username', function () {
    Livewire::test('pages::auth.register')
        ->set('name', 'Tobi Ade')
        ->set('username', 'admin')
        ->set('email', 'tobi@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasErrors('username');
});

it('normalizes the username to lowercase', function () {
    Livewire::test('pages::auth.register')
        ->set('name', 'Tobi Ade')
        ->set('username', 'TobiAde')
        ->set('email', 'tobi@example.com')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasNoErrors();

    expect(User::query()->where('email', 'tobi@example.com')->firstOrFail()->username)
        ->toBe('tobiade');
});
