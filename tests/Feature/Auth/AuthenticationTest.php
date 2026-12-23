<?php

use App\Models\QuizAttempt;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('logs a learner in', function () {
    $user = User::factory()->create([
        'email' => 'tobi@example.com',
        'password' => Hash::make('password'),
    ]);

    Livewire::test('pages::auth.login')
        ->set('email', 'tobi@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('quiz.show'));

    $this->assertAuthenticatedAs($user);
});

it('sends a learner with a completed quiz to Explore', function () {
    $user = User::factory()->create([
        'email' => 'tobi@example.com',
        'password' => Hash::make('password'),
    ]);

    QuizAttempt::factory()->for($user)->create();

    Livewire::test('pages::auth.login')
        ->set('email', 'tobi@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('explore'));

    $this->assertAuthenticatedAs($user);
});

it('uses the quiz first for passkey and other post-login redirects', function () {
    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get(route('after-login'))
        ->assertRedirect(route('quiz.show'));

    QuizAttempt::factory()->for($learner)->create();

    $this->actingAs($learner->fresh())
        ->get(route('after-login'))
        ->assertRedirect(route('explore'));
});

it('sends a code instead of logging in an unverified account', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create([
        'email' => 'tobi@example.com',
        'password' => Hash::make('password'),
    ]);

    Livewire::test('pages::auth.login')
        ->set('email', 'tobi@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    $this->assertGuest();
    Notification::assertSentTo($user, EmailOtpNotification::class);
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create([
        'email' => 'tobi@example.com',
        'password' => Hash::make('password'),
    ]);

    Livewire::test('pages::auth.login')
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});

it('throttles repeated failed logins', function () {
    $user = User::factory()->create([
        'email' => 'tobi@example.com',
        'password' => Hash::make('password'),
    ]);

    $component = Livewire::test('pages::auth.login')->set('email', $user->email);

    foreach (range(1, 5) as $attempt) {
        $component->set('password', 'wrong-password')->call('login');
    }

    $component->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors('email')
        ->assertSee('Too many sign-in attempts');
});

it('logs a user out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

it('shows the sign-in choices and opens the email step', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Start from zero. Learn by building')
        ->assertSee('Passkey')
        ->assertSee('Log in with email or password');

    Livewire::test('pages::auth.login')
        ->assertSee('Passkey')
        ->assertSee('bg-brand-600', false)
        ->assertSee('data-passkey-label', false)
        ->call('showEmail')
        ->assertSet('step', 'email')
        ->assertSee('Log in with email');
});
