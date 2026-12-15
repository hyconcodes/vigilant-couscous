<?php

use App\Models\QuizAttempt;
use App\Models\Topic;
use App\Models\User;
use Livewire\Livewire;

it('shows the saved goal at the top of the quiz and stores it with the answers', function () {
    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    $this->actingAs($user)->withSession(['pending_goal' => 'Build a portfolio page']);

    Livewire::test('pages::quiz.show')
        ->assertSet('showStatedGoal', true)
        ->assertSet('statedGoal', 'Build a portfolio page')
        ->assertSee('Your goal from the homepage')
        ->set('statedGoal', 'Build a portfolio page with CSS')
        ->set('goal', 'build_project')
        ->set('level', 'beginner')
        ->set('topics', [$topic->id])
        ->set('weeklyTime', '3_5')
        ->set('device', 'laptop')
        ->call('submit')
        ->assertHasNoErrors();

    $attempt = QuizAttempt::query()->where('user_id', $user->id)->firstOrFail();

    expect($attempt->answers['stated_goal'])->toBe('Build a portfolio page with CSS')
        ->and(session()->has('pending_goal'))->toBeFalse();
});

it('does not show the saved goal block without a pending goal', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::quiz.show')
        ->assertSet('showStatedGoal', false)
        ->assertDontSee('Your goal from the homepage');
});
