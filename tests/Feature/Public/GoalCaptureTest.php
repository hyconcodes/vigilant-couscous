<?php

use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);
    Http::preventStrayRequests();
    Queue::fake();
});

it('stores a trimmed goal with tags stripped and redirects guests to sign up', function () {
    $usersBefore = DB::table('users')->count();

    $this->post(route('goal.capture'), ['goal' => '  <b>Build a website</b>  '])
        ->assertRedirect(route('register'))
        ->assertSessionHas('pending_goal', 'Build a website');

    expect(DB::table('users')->count())->toBe($usersBefore)
        ->and(QuizAttempt::query()->count())->toBe(0);

    Http::assertNothingSent();
    Queue::assertNothingPushed();
});

it('redirects signed-in visitors after storing the goal', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('goal.capture'), ['goal' => 'Learn CSS layouts'])
        ->assertRedirect(route('quiz.show'))
        ->assertSessionHas('pending_goal', 'Learn CSS layouts');
});

it('rejects an empty, short or long goal and keeps the visitor on the page', function (string $goal) {
    $this->from(route('home'))
        ->post(route('goal.capture'), ['goal' => $goal])
        ->assertRedirect(route('home'))
        ->assertSessionHasErrors('goal')
        ->assertSessionMissing('pending_goal');
})->with([
    'empty' => [''],
    'short' => ['ab'],
    'too long' => [str_repeat('a', 161)],
]);

it('throttles goal capture after twenty attempts per minute', function () {
    for ($attempt = 1; $attempt <= 20; $attempt++) {
        $this->post(route('goal.capture'), ['goal' => 'Goal '.$attempt])
            ->assertRedirect(route('register'));
    }

    $this->post(route('goal.capture'), ['goal' => 'One too many'])
        ->assertStatus(429);
});

it('hides the goal box from signed-in visitors', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Continue learning')
        ->assertDontSee('What do you want to learn?');
});

it('shows the goal box to guests', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('What do you want to learn?')
        ->assertSee('Free to start. Your first Build is free.');
});
