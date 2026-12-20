<?php

use App\Models\User;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

function giveSecondFactorPasskey(User $user): void
{
    $user->passkeys()->create([
        'name' => 'Test phone',
        'credential_id' => 'credential-'.uniqid('', true),
        'credential' => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
    ]);
}

function giveSecondFactorTotp(User $user): void
{
    $user->forceFill([
        'two_factor_secret' => Fortify::currentEncrypter()->encrypt('secret'),
        'two_factor_confirmed_at' => now(),
    ])->save();
}

it('sends a mentor without a second factor to the security page', function () {
    $mentor = User::factory()->mentor()->withoutSecondFactor()->create();

    $this->actingAs($mentor)
        ->get(route('settings'))
        ->assertRedirect(route('security.show'));
});

it('sends a superadmin without a second factor to the security page', function () {
    $superadmin = User::factory()->superadmin()->withoutSecondFactor()->create();

    $this->actingAs($superadmin)
        ->get(route('me'))
        ->assertRedirect(route('security.show'));
});

it('lets an unenrolled mentor open the security page to enrol', function () {
    $mentor = User::factory()->mentor()->withoutSecondFactor()->create();

    $this->actingAs($mentor)
        ->get(route('security.show'))
        ->assertOk()
        ->assertSee('Your role requires a second factor');
});

it('lets a mentor with a passkey continue', function () {
    $mentor = User::factory()->mentor()->withoutSecondFactor()->create();
    giveSecondFactorPasskey($mentor);

    $this->actingAs($mentor)
        ->get(route('settings'))
        ->assertOk();
});

it('lets a mentor with an authenticator app continue', function () {
    $mentor = User::factory()->mentor()->withoutSecondFactor()->create();
    giveSecondFactorTotp($mentor);

    $this->actingAs($mentor)
        ->get(route('settings'))
        ->assertOk();
});

it('does not restrict learners', function () {
    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get(route('settings'))
        ->assertOk();
});

it('leaves public pages open to an unenrolled mentor', function () {
    $mentor = User::factory()->mentor()->withoutSecondFactor()->create();

    $this->actingAs($mentor)
        ->get(route('explore'))
        ->assertOk();
});

it('sends a privileged account to security right after a password login', function () {
    $mentor = User::factory()->mentor()->withoutSecondFactor()->create();
    $mentor->forceFill(['password' => bcrypt('password123')])->save();

    Livewire::test('pages::auth.login')
        ->set('email', $mentor->email)
        ->set('password', 'password123')
        ->call('login')
        ->assertRedirect(route('security.show'));

    $this->assertAuthenticatedAs($mentor);
});
