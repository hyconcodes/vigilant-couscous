<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\PasskeyChangedNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Livewire\Livewire;

function addPasskeyTo(User $user, array $attributes = []): Passkey
{
    return $user->passkeys()->create(array_merge([
        'name' => 'Test phone',
        'credential_id' => 'credential-'.uniqid('', true),
        'credential' => ['aaguid' => '00000000-0000-0000-0000-000000000000'],
    ], $attributes));
}

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->forceFill(['password' => bcrypt('password123')])->save();
});

it('lists only the account passkeys on the security page', function () {
    addPasskeyTo($this->user, ['name' => 'iPhone']);
    addPasskeyTo(User::factory()->create(), ['name' => 'Someone else']);

    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->assertSee('iPhone')
        ->assertDontSee('Someone else');
});

it('requires the current password before registering a passkey', function () {
    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->set('passkeyName', 'My phone')
        ->set('passkeyPassword', 'wrong-password')
        ->call('startPasskeyRegistration')
        ->assertHasErrors('passkeyPassword')
        ->assertNotDispatched('passkey-register');

    expect(session()->get('auth.password_confirmed_at'))->toBeNull();
});

it('asks the browser to register a passkey after confirming the password', function () {
    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->set('passkeyName', 'My phone')
        ->set('passkeyPassword', 'password123')
        ->call('startPasskeyRegistration')
        ->assertHasNoErrors()
        ->assertDispatched('passkey-register', name: 'My phone');

    expect(session()->get('auth.password_confirmed_at'))->not->toBeNull();
});

it('asks Google again before a passwordless account adds a passkey', function () {
    $google = User::factory()->create(['password' => null]);

    Livewire::actingAs($google)
        ->test('pages::settings.security')
        ->set('passkeyName', 'Work laptop')
        ->call('startPasskeyRegistration')
        ->assertRedirect(route('auth.google.redirect', ['intent' => 'reauth']))
        ->assertNotDispatched('passkey-register');

    expect(session()->get('reauth.passkey_name'))->toBe('Work laptop');
});

it('lets a Google only account add a passkey after a fresh Google check', function () {
    $google = User::factory()->create(['password' => null]);
    session(['auth.reauthenticated_at' => time()]);

    Livewire::actingAs($google)
        ->test('pages::settings.security')
        ->assertSee('Add a passkey')
        ->set('passkeyName', 'Work laptop')
        ->call('startPasskeyRegistration')
        ->assertHasNoErrors()
        ->assertDispatched('passkey-register', name: 'Work laptop');

    expect(session()->get('auth.password_confirmed_at'))->not->toBeNull();
});

it('expires the Google confirmation after fifteen minutes', function () {
    $google = User::factory()->create(['password' => null]);
    session(['auth.reauthenticated_at' => time() - 901]);

    Livewire::actingAs($google)
        ->test('pages::settings.security')
        ->set('passkeyName', 'Old phone')
        ->call('startPasskeyRegistration')
        ->assertRedirect(route('auth.google.redirect', ['intent' => 'reauth']));
});

it('removes a passkey from the account', function () {
    $passkey = addPasskeyTo($this->user);

    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->call('deletePasskey', $passkey->id)
        ->assertHasNoErrors();

    expect($this->user->passkeys()->count())->toBe(0);
});

it('will not remove a passkey owned by someone else', function () {
    $passkey = addPasskeyTo(User::factory()->create());

    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->call('deletePasskey', $passkey->id);

    expect($passkey->fresh())->not->toBeNull();
});

it('asks Google again before a passwordless account removes a passkey', function () {
    $google = User::factory()->create(['password' => null]);
    $passkey = addPasskeyTo($google);

    Livewire::actingAs($google)
        ->test('pages::settings.security')
        ->call('deletePasskey', $passkey->id)
        ->assertRedirect(route('auth.google.redirect', ['intent' => 'reauth']));

    expect($passkey->fresh())->not->toBeNull();
});

it('emails the account when a passkey is added or removed', function () {
    Notification::fake();

    $user = User::factory()->create();
    $passkey = addPasskeyTo($user);

    PasskeyRegistered::dispatch($user, $passkey);

    expect(AuditLog::query()->where('action', 'security.passkey_added')->exists())->toBeTrue();

    Notification::assertSentTo(
        $user,
        PasskeyChangedNotification::class,
        fn (PasskeyChangedNotification $notification): bool => $notification->added === true
            && $notification->passkeyName === $passkey->name,
    );

    PasskeyDeleted::dispatch($user, $passkey);

    Notification::assertSentTo(
        $user,
        PasskeyChangedNotification::class,
        fn (PasskeyChangedNotification $notification): bool => $notification->added === false,
    );
});

it('notifies the account when a passkey is removed from the security page', function () {
    Notification::fake();

    $passkey = addPasskeyTo($this->user);

    Livewire::actingAs($this->user)
        ->test('pages::settings.security')
        ->call('deletePasskey', $passkey->id);

    Notification::assertSentTo(
        $this->user,
        PasskeyChangedNotification::class,
        fn (PasskeyChangedNotification $notification): bool => $notification->added === false,
    );
});

it('keeps the registration endpoint behind password confirmation', function () {
    $this->actingAs($this->user)
        ->getJson(route('passkey.registration-options'))
        ->assertStatus(423);

    $this->actingAs($this->user)
        ->get(route('passkey.registration-options'))
        ->assertRedirect(route('password.confirm'));

    session(['auth.password_confirmed_at' => time()]);

    $this->actingAs($this->user)
        ->getJson(route('passkey.registration-options'))
        ->assertOk()
        ->assertJsonStructure(['options']);
});

it('blocks banned users from signing in with a passkey', function () {
    $passkey = addPasskeyTo($this->user);

    expect(Passkeys::allowsLogin(request(), $passkey))->toBeTrue();

    $this->user->forceFill(['banned_at' => now()])->save();

    expect(Passkeys::allowsLogin(request(), $passkey->fresh()))->toBeFalse();
});

it('renders the passkey email for additions and removals', function () {
    $user = User::factory()->create();

    $added = (new PasskeyChangedNotification('My phone', true, '127.0.0.1', 'Chrome', now()->toDayDateTimeString()))
        ->toMail($user)
        ->render();

    $removed = (new PasskeyChangedNotification('My phone', false, '127.0.0.1', 'Chrome', now()->toDayDateTimeString()))
        ->toMail($user)
        ->render();

    expect($added)->toContain('A passkey was added')->toContain('My phone')
        ->and($removed)->toContain('A passkey was removed')->toContain('My phone');
});

it('offers passkey sign in on the login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-passkey-login', false);
});
