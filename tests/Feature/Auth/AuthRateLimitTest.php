<?php

use App\Actions\Auth\EmailOtpService;
use App\Enums\OtpPurpose;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('blocks password login after five failed attempts for one account', function () {
    User::factory()->create(['email' => 'amaka@example.com']);

    $component = Livewire::test('pages::auth.login')
        ->set('email', 'amaka@example.com')
        ->set('password', 'wrong-password');

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $component->call('login')->assertHasErrors('email');
    }

    $component->call('login');

    expect($component->errors()->first('email'))->toContain('Too many sign-in attempts');
});

it('clears the login limit after a successful sign in', function () {
    $user = User::factory()->create(['email' => 'tobi@example.com']);
    $user->forceFill(['password' => bcrypt('password123')])->save();

    $component = Livewire::test('pages::auth.login')
        ->set('email', 'tobi@example.com');

    for ($attempt = 0; $attempt < 4; $attempt++) {
        $component->set('password', 'wrong-password')->call('login')->assertHasErrors('email');
    }

    $component->set('password', 'password123')->call('login');

    $component->set('password', 'wrong-password')->call('login');

    expect($component->errors()->first('email'))->toBe('These credentials do not match our records.');
});

it('limits sign-ups per IP', function () {
    Notification::fake();
    config(['limits.register.attempts' => 2]);

    foreach (['amaka', 'tobi'] as $name) {
        Livewire::test('pages::auth.register')
            ->set('name', ucfirst($name))
            ->set('username', $name.'_test')
            ->set('email', $name.'_test@example.com')
            ->set('password', 'Password123')
            ->set('password_confirmation', 'Password123')
            ->set('termsAccepted', true)
            ->call('register')
            ->assertHasNoErrors();
    }

    $blocked = Livewire::test('pages::auth.register')
        ->set('name', 'Chidi')
        ->set('username', 'chidi_test')
        ->set('email', 'chidi_test@example.com')
        ->set('password', 'Password123')
        ->set('password_confirmation', 'Password123')
        ->set('termsAccepted', true)
        ->call('register');

    expect($blocked->errors()->first('email'))->toContain('Too many sign-up attempts');
});

it('limits password reset requests per email address', function () {
    Notification::fake();
    config(['limits.forgot_email.attempts' => 1]);

    User::factory()->create(['email' => 'reset@example.com']);

    Livewire::test('pages::auth.forgot-password')
        ->set('email', 'reset@example.com')
        ->call('send');

    // Past the 60 second code cooldown, the hourly per-address cap still holds.
    $this->travel(61)->seconds();

    Livewire::test('pages::auth.forgot-password')
        ->set('email', 'reset@example.com')
        ->call('send');

    Notification::assertSentTimes(EmailOtpNotification::class, 1);
});

it('limits verification codes per IP', function () {
    Notification::fake();
    config(['limits.otp_send.attempts' => 2]);

    $service = app(EmailOtpService::class);
    $first = User::factory()->unverified()->create();
    $second = User::factory()->unverified()->create();
    $third = User::factory()->unverified()->create();

    $service->send($first, OtpPurpose::EmailVerification);
    $service->send($second, OtpPurpose::EmailVerification);

    expect(fn () => $service->send($third, OtpPurpose::EmailVerification))
        ->toThrow(ValidationException::class);
});

it('limits code attempts per IP', function () {
    Notification::fake();
    config(['limits.otp_verify.attempts' => 2]);

    $user = User::factory()->unverified()->create();
    $service = app(EmailOtpService::class);

    $service->send($user, OtpPurpose::EmailVerification);

    foreach (range(1, 2) as $attempt) {
        expect(fn () => $service->verify($user, OtpPurpose::EmailVerification, '000000'))
            ->toThrow(ValidationException::class);
    }

    $error = null;

    try {
        $service->verify($user, OtpPurpose::EmailVerification, '000000');
    } catch (ValidationException $exception) {
        $error = $exception;
    }

    expect($error)->not->toBeNull()
        ->and($error->errors()['code'][0])->toContain('Too many code attempts');
});

it('throttles the Google redirect per IP', function () {
    config([
        'limits.google_redirect.attempts' => 2,
        'services.google.client_id' => 'test-client',
        'services.google.client_secret' => 'test-secret',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.30']);

    $this->get(route('auth.google.redirect'))->assertStatus(302);
    $this->get(route('auth.google.redirect'))->assertStatus(302);
    $this->get(route('auth.google.redirect'))->assertStatus(429);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.31']);

    $this->get(route('auth.google.redirect'))->assertStatus(302);
});

it('throttles the Google callback per IP', function () {
    config(['limits.google_callback.attempts' => 2]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.40']);

    $this->get(route('auth.google.callback', ['error' => 'access_denied']))->assertStatus(302);
    $this->get(route('auth.google.callback', ['error' => 'access_denied']))->assertStatus(302);
    $this->get(route('auth.google.callback', ['error' => 'access_denied']))->assertStatus(429);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.41']);

    $this->get(route('auth.google.callback', ['error' => 'access_denied']))->assertStatus(302);
});

it('throttles the payment webhook per IP', function () {
    config(['limits.webhooks.attempts' => 2]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);

    $this->postJson(route('webhooks.bachs'), [])->assertStatus(401);
    $this->postJson(route('webhooks.bachs'), [])->assertStatus(401);
    $this->postJson(route('webhooks.bachs'), [])->assertStatus(429);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11']);

    $this->postJson(route('webhooks.bachs'), [])->assertStatus(401);
});
