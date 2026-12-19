<?php

use App\Models\User;
use Livewire\Livewire;

it('lets a learner close their own account with a typed confirmation', function () {
    $user = User::factory()->create(['username' => 'amaka_obi']);
    $user->profile()->updateOrCreate([], ['headline' => 'Learning in public']);

    Livewire::actingAs($user)
        ->test('pages::settings')
        ->set('deleteConfirmation', 'amaka_obi')
        ->call('deleteAccount')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertSoftDeleted('users', ['id' => $user->id]);
    $this->assertGuest();
});

it('refuses deletion when the username does not match', function () {
    $user = User::factory()->create(['username' => 'tobi_ade']);

    Livewire::actingAs($user)
        ->test('pages::settings')
        ->set('deleteConfirmation', 'tobi')
        ->call('deleteAccount')
        ->assertHasErrors('deleteConfirmation');

    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    $this->assertAuthenticatedAs($user);
});

it('refuses deletion when the field is empty', function () {
    $user = User::factory()->create(['username' => 'chidi_e']);

    Livewire::actingAs($user)
        ->test('pages::settings')
        ->call('deleteAccount')
        ->assertHasErrors('deleteConfirmation');

    $this->assertNotSoftDeleted('users', ['id' => $user->id]);
});

it('hides the closed portfolio from the public', function () {
    $user = User::factory()->create(['username' => 'zainab_k']);

    Livewire::actingAs($user)
        ->test('pages::settings')
        ->set('deleteConfirmation', 'zainab_k')
        ->call('deleteAccount');

    $this->get(route('portfolio.show', 'zainab_k'))->assertNotFound();
});

it('does not let a superadmin close the account from settings', function () {
    $admin = User::factory()->superadmin()->create(['username' => 'owner']);

    Livewire::actingAs($admin)
        ->test('pages::settings')
        ->set('deleteConfirmation', 'owner')
        ->call('deleteAccount')
        ->assertHasErrors('deleteConfirmation');

    $this->assertNotSoftDeleted('users', ['id' => $admin->id]);
    $this->assertAuthenticatedAs($admin);
});
