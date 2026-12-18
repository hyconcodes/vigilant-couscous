<?php

use App\Models\User;
use Livewire\Livewire;

it('redirects an incomplete profile to the completion form', function () {
    $user = User::factory()->create();
    $user->profile->forceFill([
        'terms_accepted_at' => null,
        'terms_version' => null,
    ])->save();

    $this->actingAs($user)
        ->get(route('me'))
        ->assertRedirect(route('welcome.profile'));

    $this->get(route('terms'))->assertOk();
    $this->get(route('privacy'))->assertOk();
});

it('completes only the missing fields and stores terms', function () {
    $user = User::factory()->create(['name' => '', 'username' => null]);
    $user->profile->forceFill([
        'terms_accepted_at' => null,
        'terms_version' => null,
    ])->save();

    $this->actingAs($user)
        ->withSession(['url.intended' => route('settings')]);

    $suggested = $user->profile->suggestedNameFromEmail();

    Livewire::test('pages::welcome.profile')
        ->assertSet('name', $suggested)
        ->set('name', 'Ada Okafor')
        ->set('username', 'ada_okafor')
        ->set('termsAccepted', true)
        ->call('complete')
        ->assertHasNoErrors()
        ->assertRedirect(route('settings'));

    expect($user->fresh()->name)->toBe('Ada Okafor')
        ->and($user->fresh()->username)->toBe('ada_okafor')
        ->and($user->fresh()->profile->terms_accepted_at)->not->toBeNull()
        ->and($user->fresh()->profile->terms_version)->toBe(config('legal.terms_version'));
});

it('does not show the form when the profile is complete', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('welcome.profile'))
        ->assertRedirect(route('explore'));
});
