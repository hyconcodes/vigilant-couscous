<?php

use App\Actions\Auth\SendCreatePasswordLink;
use App\Events\ProfileCompleted;
use App\Listeners\SendCreatePasswordLinkForCompletedProfile;
use App\Models\User;
use App\Notifications\CreatePasswordNotification;
use App\Notifications\PasswordWasSetNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
});

it('sends one password setup email and stores the sent time', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    app(SendCreatePasswordLink::class)->handle($user);

    Notification::assertSentToTimes($user, CreatePasswordNotification::class, 1);
    expect($user->fresh()->password_setup_sent_at)->not->toBeNull();
});

it('does not send the automatic password email twice', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    $listener = app(SendCreatePasswordLinkForCompletedProfile::class);

    $listener->handle(new ProfileCompleted($user));
    $listener->handle(new ProfileCompleted($user->fresh()));

    Notification::assertSentToTimes($user, CreatePasswordNotification::class, 1);
});

it('sets a password once from a setup link and logs the user in', function () {
    Event::fake([PasswordReset::class]);

    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    $token = null;
    app(SendCreatePasswordLink::class)->handle($user);

    Notification::assertSentTo($user, CreatePasswordNotification::class, function (CreatePasswordNotification $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    expect($token)->not->toBeNull();

    Livewire::withQueryParams(['email' => $user->email])
        ->test('pages::account.create-password', ['token' => $token])
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('settings'));

    expect($user->fresh()->password_set_at)->not->toBeNull()
        ->and($user->fresh()->hasPassword())->toBeTrue()
        ->and($user->fresh()->remember_token)->not->toBeNull();

    Event::assertDispatched(PasswordReset::class);
    Notification::assertSentTo($user, PasswordWasSetNotification::class);
    $this->assertAuthenticatedAs($user);

    Livewire::withQueryParams(['email' => $user->email])
        ->test('pages::account.create-password', ['token' => $token])
        ->assertSet('state', 'invalid');
});

it('rejects an expired or already used setup token', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    config(['auth.passwords.setup.expire' => 0]);
    $token = Password::broker('setup')->createToken($user);

    Livewire::withQueryParams(['email' => $user->email])
        ->test('pages::account.create-password', ['token' => $token])
        ->assertSet('state', 'invalid');
});

it('throttles repeated setup link requests', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
        'password_setup_sent_at' => null,
    ]);

    $action = app(SendCreatePasswordLink::class);
    $action->handle($user);
    $action->handle($user);

    Notification::assertSentToTimes($user, CreatePasswordNotification::class, 1);
});

it('lets a Google-only user use the forgot password flow', function () {
    $user = User::factory()->create([
        'password' => null,
        'password_set_at' => null,
    ]);

    Livewire::test('pages::auth.forgot-password')
        ->set('email', $user->email)
        ->call('send')
        ->assertHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('does not reveal whether an email exists on the forgot password form', function () {
    Livewire::test('pages::auth.forgot-password')
        ->set('email', 'nobody@example.com')
        ->call('send')
        ->assertHasNoErrors()
        ->assertDispatched('toast');
});
