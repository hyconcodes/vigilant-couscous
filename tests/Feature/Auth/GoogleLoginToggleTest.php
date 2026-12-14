<?php

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;
use Livewire\Livewire;

it('shows the Google button but blocks it when Google sign-in is off', function () {
    Setting::set(SettingKey::GoogleLoginEnabled, false);

    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Continue with Google')
        ->assertSee('Google sign-in is coming soon', false)
        ->assertDontSee(route('auth.google.redirect'), false);
});

it('lets a superadmin turn Google sign-in on', function () {
    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->assertSet('googleLoginEnabled', false)
        ->set('googleLoginEnabled', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::GoogleLoginEnabled))->toBeTrue();

    auth()->logout();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee(route('auth.google.redirect'), false)
        ->assertDontSee('Google sign-in is coming soon', false);
});

it('shows a friendly message when Google keys are missing', function () {
    Setting::set(SettingKey::GoogleLoginEnabled, true);
    config([
        'services.google.client_id' => null,
        'services.google.client_secret' => null,
    ]);

    $this->get(route('auth.google.redirect'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');
});
