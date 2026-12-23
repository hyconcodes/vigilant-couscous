<?php

use App\Enums\OtpPurpose;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Notifications\PasswordWasSetNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\Otp;

beforeEach(function () {
    Notification::fake();
});

it('sends a reset code without revealing whether the account exists', function () {
    $user = User::factory()->create();

    Livewire::test('pages::auth.forgot-password')
        ->set('email', $user->email)
        ->call('send')
        ->assertHasNoErrors()
        ->assertRedirect(route('password.reset'));

    Notification::assertSentTo($user, EmailOtpNotification::class, fn (EmailOtpNotification $notification): bool => $notification->purpose === OtpPurpose::PasswordReset);

    Livewire::test('pages::auth.forgot-password')
        ->set('email', 'nobody@example.com')
        ->call('send')
        ->assertHasNoErrors()
        ->assertRedirect(route('password.reset'));
});

it('resets the password with a valid code and signs the learner in', function () {
    $user = User::factory()->create([
        'email' => 'tobi@example.com',
    ]);

    Livewire::test('pages::auth.forgot-password')
        ->set('email', $user->email)
        ->call('send');

    $code = Otp::codeFor($user, OtpPurpose::PasswordReset);

    session()->put('password_reset_email', $user->email);

    Livewire::test('pages::auth.reset-password')
        ->set('email', $user->email)
        ->set('code', $code)
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('quiz.show'));

    expect(Hash::check('new-password-123', $user->fresh()->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, PasswordWasSetNotification::class);
});

it('rejects an invalid reset code', function () {
    $user = User::factory()->create();

    session()->put('password_reset_email', $user->email);

    Livewire::test('pages::auth.reset-password')
        ->set('email', $user->email)
        ->set('code', '000000')
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('resetPassword')
        ->assertHasErrors('code');

    $this->assertGuest();
});
