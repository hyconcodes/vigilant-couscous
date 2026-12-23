<?php

use App\Actions\Auth\GenerateUsername;
use App\Enums\Currency;
use App\Enums\OtpPurpose;
use App\Enums\Role;
use App\Mail\WelcomeToPraxcamp;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\Otp;

beforeEach(function () {
    Notification::fake();
});

it('does not ask for currency or country at registration', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertDontSee('Preferred currency')
        ->assertDontSee('Two-letter code');
});

it('registers an unverified learner and creates a profile', function () {
    Livewire::test('pages::auth.register')
        ->set('name', 'Amaka Obi')
        ->set('username', 'amaka_obi')
        ->set('email', 'amaka@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'amaka@example.com')->firstOrFail();

    expect($user->role)->toBe(Role::Learner)
        ->and($user->username)->toBe('amaka')
        ->and($user->country)->toBeNull()
        ->and($user->preferred_currency)->toBe(Currency::Ngn)
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->profile)->not->toBeNull();

    $this->assertGuest();
    Otp::codeFor($user, OtpPurpose::EmailVerification);
});

it('verifies the code, welcomes the learner and sends them to Explore', function () {
    Mail::fake();

    Livewire::test('pages::auth.register')
        ->set('name', 'Amaka Obi')
        ->set('username', 'amaka_obi')
        ->set('email', 'amaka@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'amaka@example.com')->firstOrFail();
    $code = Otp::codeFor($user, OtpPurpose::EmailVerification);

    session()->put('pending_verification_user_id', $user->id);

    Livewire::test('pages::auth.verify-email')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertRedirect(route('quiz.show'));

    $this->assertAuthenticatedAs($user);

    expect($user->fresh()->email_verified_at)->not->toBeNull()
        ->and($user->fresh()->welcome_email_sent_at)->not->toBeNull();

    Mail::assertQueued(WelcomeToPraxcamp::class);
});

it('rejects a wrong verification code', function () {
    Livewire::test('pages::auth.register')
        ->set('name', 'Amaka Obi')
        ->set('username', 'amaka_obi')
        ->set('email', 'amaka@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register');

    $user = User::query()->where('email', 'amaka@example.com')->firstOrFail();
    session()->put('pending_verification_user_id', $user->id);

    Livewire::test('pages::auth.verify-email')
        ->set('code', '000000')
        ->call('verify')
        ->assertHasErrors('code');

    $this->assertGuest();
});

it('rejects a duplicate email', function () {
    User::factory()->create([
        'username' => 'taken_name',
        'email' => 'taken@example.com',
    ]);

    Livewire::test('pages::auth.register')
        ->set('name', 'Tobi Ade')
        ->set('email', 'taken@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasErrors('email');
});

it('ignores a manually supplied reserved username and generates a safe one', function () {
    Livewire::test('pages::auth.register')
        ->set('name', 'Tobi Ade')
        ->set('username', 'admin')
        ->set('email', 'tobi@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasNoErrors();

    $username = User::query()->where('email', 'tobi@example.com')->firstOrFail()->username;

    expect($username)->toBe('tobi')
        ->and(GenerateUsername::isReserved($username))->toBeFalse();
});

it('generates a lowercase username', function () {
    Livewire::test('pages::auth.register')
        ->set('name', 'Tobi Ade')
        ->set('email', 'Tobi@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register')
        ->assertHasNoErrors();

    expect(User::query()->where('email', 'tobi@example.com')->firstOrFail()->username)
        ->toBe('tobi');
});

it('walks through the name and email steps and shows password progress', function () {
    Notification::fake();

    Livewire::test('pages::auth.register')
        ->set('name', 'Amaka Obi')
        ->call('nextStep')
        ->assertSet('step', 2)
        ->assertNotDispatched('toast');

    Livewire::test('pages::auth.register')
        ->set('step', 2)
        ->set('password', 'Password1')
        ->assertSet('passwordRuleState.length', true)
        ->assertSet('passwordRuleState.upper', true)
        ->assertSet('passwordRuleState.lower', true)
        ->assertSet('passwordRuleState.number', true)
        ->set('password_confirmation', 'Password1')
        ->assertSet('passwordMatch', true)
        ->set('password_confirmation', 'nope')
        ->assertSet('passwordMatch', false)
        ->assertNotDispatched('toast');
});
