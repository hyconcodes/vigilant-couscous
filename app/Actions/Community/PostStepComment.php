<?php

namespace App\Actions\Community;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Step;
use App\Models\User;
use InvalidArgumentException;

final class PostStepComment
{
    public function handle(User $user, Step $step, string $body, bool $isQuestion = false, ?Comment $parent = null): Comment
    {
        abort_unless(
            $step->build->accessibleStepsFor($user)->contains('id', $step->id),
            403,
        );

        if ($parent) {
            if ($parent->commentable_type !== $step->getMorphClass()
                || $parent->commentable_id !== $step->id
                || $parent->parent_id !== null) {
                throw new InvalidArgumentException('You can only reply to a comment on this Step.');
            }
        }

        return Comment::query()->create([
            'user_id' => $user->id,
            'commentable_type' => $step->getMorphClass(),
            'commentable_id' => $step->id,
            'parent_id' => $parent?->id,
            'body' => trim($body),
            'is_question' => $parent ? false : $isQuestion,
            'is_answer' => false,
            'status' => CommentStatus::Published,
        ]);
    }
}
