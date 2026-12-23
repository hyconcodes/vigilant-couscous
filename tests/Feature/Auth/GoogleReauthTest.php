<?php

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeReauthGoogle(array $overrides = []): SocialiteUser
{
    return SocialiteUser::fake(array_merge([
        'id' => 'google-123',
        'name' => 'Ada Okafor',
        'email' => 'ada@example.com',
        'email_verified' => true,
    ], $overrides));
}

function googleOnlyUserForReauth(): User
{
    $user = User::factory()->create(['email' => 'ada@example.com', 'password' => null]);

    SocialAccount::factory()->create([
        'user_id' => $user->id,
        'provider' => 'google',
        'provider_user_id' => 'google-123',
        'email' => 'ada@example.com',
    ]);

    return $user;
}

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client-id',
        'services.google.client_secret' => 'test-client-secret',
    ]);

    Notification::fake();
    Mail::fake();
    Queue::fake();
});

it('records a fresh Google confirmation on the signed-in account', function () {
    $user = googleOnlyUserForReauth();

    Socialite::fake('google', fakeReauthGoogle());

    $this->actingAs($user)
        ->withSession(['google.intent' => 'reauth'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('security.show'));

    expect(session('auth.reauthenticated_at'))->not->toBeNull()
        ->and(auth()->id())->toBe($user->id);
});

it('will not confirm with a different Google account', function () {
    $user = googleOnlyUserForReauth();

    Socialite::fake('google', fakeReauthGoogle([
        'id' => 'google-999',
        'email' => 'other@example.com',
    ]));

    $this->actingAs($user)
        ->withSession(['google.intent' => 'reauth'])
        ->get(route('auth.google.callback'))
        ->assertRedirect(route('security.show'))
        ->assertSessionHasErrors('google');

    expect(session('auth.reauthenticated_at'))->toBeNull();
});

it('stores the reauth intent when the signed-in user asks for it', function () {
    $user = User::factory()->create();

    Socialite::fake('google', fakeReauthGoogle());

    $this->actingAs($user)
        ->get(route('auth.google.redirect', ['intent' => 'reauth']))
        ->assertRedirect();

    expect(session('google.intent'))->toBe('reauth');
});

it('does not keep a reauth intent for a guest', function () {
    Socialite::fake('google', fakeReauthGoogle());

    $this->get(route('auth.google.redirect', ['intent' => 'reauth']))->assertRedirect();

    expect(session('google.intent'))->toBeNull();
});

it('marks a normal Google sign-in as freshly confirmed', function () {
    Socialite::fake('google', fakeReauthGoogle());

    $this->get(route('auth.google.callback'))->assertRedirect(route('quiz.show'));

    expect(session('auth.reauthenticated_at'))->not->toBeNull();
});
