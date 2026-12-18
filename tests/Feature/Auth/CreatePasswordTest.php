<?php

use App\Actions\Auth\SendPasswordSetupCode;
use App\Enums\OtpPurpose;
use App\Events\ProfileCompleted;
use App\Listeners\SendPasswordSetupCodeForCompletedProfile;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Notifications\PasswordWasSetNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\Otp;

beforeEach(function () {
    Notification::fake();
});

it('sends one password setup code and stores the sent time', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    app(SendPasswordSetupCode::class)->handle($user, true);

    Notification::assertSentToTimes($user, EmailOtpNotification::class, 1);
    expect($user->fresh()->password_setup_sent_at)->not->toBeNull();
});

it('does not send the automatic password code twice', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    $listener = app(SendPasswordSetupCodeForCompletedProfile::class);

    $listener->handle(new ProfileCompleted($user));
    $listener->handle(new ProfileCompleted($user->fresh()));

    Notification::assertSentToTimes($user, EmailOtpNotification::class, 1);
});

it('sets a password from a valid code', function () {
    Event::fake([PasswordReset::class]);

    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    app(SendPasswordSetupCode::class)->handle($user);
    $code = Otp::codeFor($user, OtpPurpose::PasswordSetup);

    $this->actingAs($user);

    Livewire::test('pages::account.create-password')
        ->set('code', $code)
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('settings'));

    expect($user->fresh()->password_set_at)->not->toBeNull()
        ->and($user->fresh()->hasPassword())->toBeTrue();

    Event::assertDispatched(PasswordReset::class);
    Notification::assertSentTo($user, PasswordWasSetNotification::class);
    $this->assertAuthenticatedAs($user);
});

it('rejects a reused setup code', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    app(SendPasswordSetupCode::class)->handle($user);
    $code = Otp::codeFor($user, OtpPurpose::PasswordSetup);

    $this->actingAs($user);

    Livewire::test('pages::account.create-password')
        ->set('code', $code)
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('save')
        ->assertRedirect(route('settings'));

    Livewire::test('pages::account.create-password')
        ->set('code', $code)
        ->set('password', 'another-password-123')
        ->set('password_confirmation', 'another-password-123')
        ->call('save')
        ->assertHasErrors('code');
});

it('throttles repeated setup code requests', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    $action = app(SendPasswordSetupCode::class);
    $action->handle($user);

    expect(fn () => $action->handle($user))->toThrow(ValidationException::class);

    Notification::assertSentToTimes($user, EmailOtpNotification::class, 1);
});
