<?php

use App\Actions\Community\PostStepComment;
use App\Models\Build;
use App\Models\Comment;
use App\Models\Step;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function commentStep(): Step
{
    return Build::factory()->published()->withSteps()->create()->steps->first();
}

it('posts a question on a step', function () {
    $step = commentStep();
    $learner = User::factory()->subscribed()->create();
    $this->actingAs($learner);

    Livewire::test('step-comments', ['step' => $step])
        ->set('body', 'How do I run this?')
        ->set('isQuestion', true)
        ->call('post')
        ->assertHasNoErrors()
        ->assertDispatched('toast');

    $comment = Comment::query()->firstOrFail();

    expect($comment->body)->toBe('How do I run this?')
        ->and($comment->is_question)->toBeTrue()
        ->and($comment->user_id)->toBe($learner->id);
});

it('posts a reply under a question', function () {
    $step = commentStep();
    $asker = User::factory()->subscribed()->create();
    $mentor = $step->build->owner;

    $question = app(PostStepComment::class)->handle($asker, $step, 'How does this work?', true);
    $reply = app(PostStepComment::class)->handle($mentor, $step, 'Try this first.', false, $question);

    expect($reply->parent_id)->toBe($question->id)
        ->and($reply->is_question)->toBeFalse();
});

it('lets the asker mark a reply as the answer', function () {
    $step = commentStep();
    $asker = User::factory()->subscribed()->create();

    $question = app(PostStepComment::class)->handle($asker, $step, 'How does this work?', true);
    $reply = app(PostStepComment::class)->handle($step->build->owner, $step, 'Try this first.', false, $question);

    $this->actingAs($asker);

    Livewire::test('step-comments', ['step' => $step])
        ->call('markAnswer', $reply->id)
        ->assertHasNoErrors()
        ->assertDispatched('toast');

    expect($reply->fresh()->is_answer)->toBeTrue();
});

it('lets the build owner mark an answer', function () {
    $step = commentStep();
    $asker = User::factory()->subscribed()->create();

    $question = app(PostStepComment::class)->handle($asker, $step, 'How does this work?', true);
    $reply = app(PostStepComment::class)->handle(User::factory()->subscribed()->create(), $step, 'Try this first.', false, $question);

    expect(Gate::forUser($step->build->owner)->allows('markAnswer', $reply))->toBeTrue();
});

it('forbids unrelated learners from marking an answer', function () {
    $step = commentStep();
    $asker = User::factory()->subscribed()->create();
    $other = User::factory()->subscribed()->create();

    $question = app(PostStepComment::class)->handle($asker, $step, 'How does this work?', true);
    $reply = app(PostStepComment::class)->handle($step->build->owner, $step, 'Try this first.', false, $question);

    expect(Gate::forUser($other)->allows('markAnswer', $reply))->toBeFalse();
});

it('blocks comments on a locked paid step', function () {
    $build = Build::factory()->paid()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);
    $locked = Step::factory()->for($build)->create([
        'position' => 1,
        'is_free_preview' => false,
    ]);

    $user = User::factory()->create();

    expect(fn () => app(PostStepComment::class)->handle($user, $locked, 'Locked comment'))
        ->toThrow(HttpException::class);
});

it('does not expose Step comments to a guest without a subscription', function () {
    $step = commentStep();

    $this->get(route('learn.show', $step->build))->assertForbidden();

    expect(Comment::query()->count())->toBe(0);
});
