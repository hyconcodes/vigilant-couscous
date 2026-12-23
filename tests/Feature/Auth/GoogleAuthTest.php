<?php

use App\Actions\Auth\GenerateUsername;
use App\Actions\Auth\ResolveGoogleUser;
use App\Enums\OtpPurpose;
use App\Jobs\DownloadAvatar;
use App\Mail\WelcomeToPraxcamp;
use App\Models\AuditLog;
use App\Models\SocialAccount;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
    ]);

    Notification::fake();
    Mail::fake();
    Queue::fake();
});

function fakeGoogle(array $overrides = []): SocialiteUser
{
    return SocialiteUser::fake(array_merge([
        'id' => 'google-123',
        'name' => 'Ada Okafor',
        'email' => 'ada@example.com',
        'email_verified' => true,
        'avatar' => 'https://lh3.googleusercontent.com/a/avatar.png',
    ], $overrides));
}

it('shows the Google button and consent line on login and register', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Continue with Google')
        ->assertSee('Terms')
        ->assertSee('Privacy Policy');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Sign up with Google')
        ->assertSee('Step 1 of 3')
        ->assertSee('Full name');
});

it('creates a complete account for a new Google user', function () {
    Socialite::fake('google', fakeGoogle());

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('quiz.show'));

    $user = User::query()->where('email', 'ada@example.com')->firstOrFail();

    expect($user->name)->toBe('Ada Okafor')
        ->and($user->username)->toBe('ada')
        ->and($user->password)->toBeNull()
        ->and($user->password_set_at)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->profile->terms_accepted_at)->not->toBeNull()
        ->and($user->profile->terms_version)->toBe(config('legal.terms_version'))
        ->and($user->socialAccounts()->where('provider', 'google')->exists())->toBeTrue()
        ->and($user->password_setup_sent_at)->not->toBeNull();

    Queue::assertPushed(DownloadAvatar::class);
    Notification::assertSentTo($user, EmailOtpNotification::class, fn (EmailOtpNotification $notification): bool => $notification->purpose === OtpPurpose::PasswordSetup);
    Mail::assertQueued(WelcomeToPraxcamp::class);
    $this->assertAuthenticatedAs($user);

    $this->actingAs($user->fresh());
    $this->get(route('home'))
        ->assertOk()
        ->assertSee("You can add a password with a 6-digit code. It's optional.", false)
        ->assertSee('Set a password');
});

it('keeps a missing Google name empty and requires confirmation', function () {
    Socialite::fake('google', fakeGoogle([
        'id' => 'google-no-name',
        'name' => null,
        'email' => 'tayo.ade@example.com',
    ]));

    $this->get(route('auth.google.callback'))->assertRedirect(route('quiz.show'));

    $user = User::query()->where('email', 'tayo.ade@example.com')->firstOrFail();

    expect($user->name)->toBe('')
        ->and($user->profile->missingFields())->toContain('name');

    $this->actingAs($user)
        ->get(route('welcome.profile'))
        ->assertOk()
        ->assertSee('Finish your profile')
        ->assertSee('Tayo Ade');

    Notification::assertNotSentTo($user, EmailOtpNotification::class);
});

it('logs a returning Google user in through the social account', function () {
    $user = User::factory()->create(['email' => 'ada@example.com']);
    SocialAccount::factory()->for($user)->create([
        'provider' => 'google',
        'provider_user_id' => 'google-returning',
        'email' => 'ada@example.com',
    ]);

    Socialite::fake('google', fakeGoogle([
        'id' => 'google-returning',
        'email' => 'ada@example.com',
    ]));

    $this->get(route('auth.google.callback'))->assertRedirect(route('quiz.show'));

    $this->assertAuthenticatedAs($user);
    expect(User::query()->count())->toBe(1);
});

it('links a verified local account with the same email', function () {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'email_verified_at' => now(),
        'password' => 'secret-password',
    ]);

    Socialite::fake('google', fakeGoogle());

    $this->get(route('auth.google.callback'))->assertRedirect(route('quiz.show'));

    expect($user->fresh()->password)->not->toBeNull()
        ->and($user->fresh()->socialAccounts()->where('provider', 'google')->exists())->toBeTrue();
});

it('wipes an unverified local password when Google proves the email', function () {
    $user = User::factory()->create([
        'email' => 'ada@example.com',
        'email_verified_at' => null,
        'password' => 'attacker-password',
        'password_set_at' => now(),
    ]);

    Socialite::fake('google', fakeGoogle());

    $this->get(route('auth.google.callback'))->assertRedirect(route('quiz.show'));

    expect($user->fresh()->password)->toBeNull()
        ->and($user->fresh()->password_set_at)->toBeNull()
        ->and($user->fresh()->email_verified_at)->not->toBeNull()
        ->and($user->fresh()->socialAccounts()->where('provider', 'google')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'auth.google.linked_unverified')->exists())->toBeTrue();
});

it('refuses an unverified Google email', function () {
    Socialite::fake('google', fakeGoogle([
        'email_verified' => false,
    ]));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    expect(User::query()->where('email', 'ada@example.com')->exists())->toBeFalse();
});

it('handles a cancelled Google sign-in', function () {
    $this->get(route('auth.google.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');
});

it('handles an invalid OAuth state', function () {
    Socialite::shouldReceive('driver->setScopes->user')
        ->once()
        ->andThrow(new InvalidStateException('invalid state'));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');
});

it('lets a signed-in user connect Google from settings', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('auth.google.redirect', ['intent' => 'link']))
        ->assertSessionHas('google.intent', 'link');

    Socialite::fake('google', fakeGoogle([
        'id' => 'google-link',
        'email' => 'ada@example.com',
    ]));

    $this->get(route('auth.google.callback'))
        ->assertRedirect(route('settings'));

    expect($user->fresh()->socialAccounts()->where('provider', 'google')->exists())->toBeTrue();
});

it('retries username generation after a unique violation', function () {
    User::factory()->create(['username' => 'taken_name']);

    $generator = Mockery::mock(GenerateUsername::class);
    $generator->shouldReceive('handle')->andReturn('taken_name', 'race_safe_name');
    $this->app->instance(GenerateUsername::class, $generator);

    $result = app(ResolveGoogleUser::class)->handle([
        'provider_user_id' => 'google-race',
        'email' => 'race@example.com',
        'email_verified' => true,
        'name' => 'Race User',
        'avatar_url' => null,
    ]);

    expect($result['user']->username)->toBe('race_safe_name')
        ->and($result['created'])->toBeTrue();
});
