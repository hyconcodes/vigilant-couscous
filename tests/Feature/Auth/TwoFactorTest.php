<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;

function enableTwoFactorFor(User $user): string
{
    Livewire::actingAs($user)
        ->test('pages::settings.security')
        ->set('currentPassword', 'password123')
        ->call('enable')
        ->assertHasNoErrors();

    $user->refresh();
    $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

    Livewire::actingAs($user)
        ->test('pages::settings.security')
        ->set('code', (new Google2FA)->getCurrentOtp($secret))
        ->call('confirm')
        ->assertHasNoErrors();

    return $secret;
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->forceFill(['password' => bcrypt('password123')])->save();
});

it('requires the current password before starting setup', function () {
    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->set('currentPassword', 'wrong-password')
        ->call('enable')
        ->assertHasErrors('currentPassword');

    expect($this->user->fresh()->two_factor_secret)->toBeNull();
});

it('enables and confirms two-factor authentication', function () {
    $secret = enableTwoFactorFor($this->user);

    $user = $this->user->fresh();

    expect($secret)->not->toBeEmpty()
        ->and($user->two_factor_confirmed_at)->not->toBeNull()
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and($user->recoveryCodes())->toHaveCount(8);
});

it('asks for the second factor after a password login', function () {
    enableTwoFactorFor($this->user);
    auth()->logout();

    Livewire::test('pages::auth.login')
        ->set('email', $this->user->email)
        ->set('password', 'password123')
        ->call('login')
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
});

it('completes sign in with a valid authenticator code', function () {
    $secret = enableTwoFactorFor($this->user);
    auth()->logout();
    Cache::flush();

    session()->put('login.id', $this->user->id);
    session()->put('login.remember', false);

    Livewire::test('pages::auth.two-factor')
        ->set('code', (new Google2FA)->getCurrentOtp($secret))
        ->call('verify')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($this->user);
    expect(session()->has('login.id'))->toBeFalse();
});

it('accepts a recovery code only once', function () {
    enableTwoFactorFor($this->user);
    auth()->logout();
    Cache::flush();

    $code = $this->user->fresh()->recoveryCodes()[0];

    session()->put('login.id', $this->user->id);
    session()->put('login.remember', false);

    Livewire::test('pages::auth.two-factor')
        ->set('recovery', true)
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($this->user);

    expect($this->user->fresh()->recoveryCodes())->not->toContain($code);
});

it('rejects a wrong code and throttles repeated attempts', function () {
    enableTwoFactorFor($this->user);
    auth()->logout();
    Cache::flush();

    config(['limits.two_factor.attempts' => 2]);

    session()->put('login.id', $this->user->id);
    session()->put('login.remember', false);

    $component = Livewire::test('pages::auth.two-factor')
        ->set('code', '000000')
        ->call('verify')
        ->assertHasErrors('code');

    $component->set('code', '111111')->call('verify')->assertHasErrors('code');
    $component->set('code', '222222')->call('verify')->assertHasErrors('code');

    expect($component->errors()->first('code'))->toContain('Too many attempts');
    $this->assertGuest();
});

it('turns two-factor off with the current password', function () {
    enableTwoFactorFor($this->user);

    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->set('currentPassword', 'password123')
        ->call('disable')
        ->assertHasNoErrors();

    expect($this->user->fresh()->two_factor_secret)->toBeNull()
        ->and($this->user->fresh()->two_factor_confirmed_at)->toBeNull();
});

it('will not enable two-factor for a Google only account', function () {
    $google = User::factory()->create(['password' => null]);

    Livewire::actingAs($google)
        ->test('pages::settings.security')
        ->call('enable')
        ->assertHasErrors('currentPassword');

    expect($google->fresh()->two_factor_secret)->toBeNull();
});

it('keeps guests out of the security page', function () {
    $this->get(route('security.show'))->assertRedirect(route('login'));
});

it('requires password confirmation for the fortify two-factor endpoints', function () {
    $this->actingAs($this->user)
        ->getJson(route('two-factor.recovery-codes'))
        ->assertStatus(423);
});
