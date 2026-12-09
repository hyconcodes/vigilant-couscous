<?php

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Showcase;
use App\Models\User;
use Livewire\Livewire;

it('posts a comment on a Showcase', function () {
    $user = User::factory()->create();
    $showcase = Showcase::factory()->create();
    $this->actingAs($user);

    Livewire::test('showcase-comments', ['showcase' => $showcase])
        ->set('body', 'This is a great project. How long did it take?')
        ->set('isQuestion', true)
        ->call('post')
        ->assertHasNoErrors();

    $comment = Comment::query()->where('commentable_id', $showcase->id)->firstOrFail();

    expect($comment->user_id)->toBe($user->id)
        ->and($comment->is_question)->toBeTrue()
        ->and($comment->status)->toBe(CommentStatus::Published);
});

it('marks a reply as the answer on a Showcase question', function () {
    $owner = User::factory()->create();
    $asker = User::factory()->create();
    $answerer = User::factory()->create();
    $showcase = Showcase::factory()->for($owner)->create();

    $question = Comment::factory()->create([
        'user_id' => $asker->id,
        'commentable_type' => Showcase::class,
        'commentable_id' => $showcase->id,
        'is_question' => true,
    ]);

    $reply = Comment::factory()->create([
        'user_id' => $answerer->id,
        'commentable_type' => Showcase::class,
        'commentable_id' => $showcase->id,
        'parent_id' => $question->id,
        'is_answer' => false,
    ]);

    $this->actingAs($owner);

    Livewire::test('showcase-comments', ['showcase' => $showcase])
        ->call('markAnswer', $reply->id)
        ->assertHasNoErrors();

    expect($reply->fresh()->is_answer)->toBeTrue();
});

it('hides the Showcase comment thread from visitors when the Showcase is private', function () {
    $showcase = Showcase::factory()->private()->create();

    $this->get(route('portfolio.showcase', [
        'user' => $showcase->user->username,
        'showcase' => $showcase,
    ]))->assertNotFound();
});
