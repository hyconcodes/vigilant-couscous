<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Step;
use App\Models\User;

class CommentPolicy
{
    public function view(?User $user, Comment $comment): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function markAnswer(User $user, Comment $comment): bool
    {
        if (! $comment->parent_id || ! $comment->parent?->is_question) {
            return false;
        }

        $step = $comment->commentable;

        if (! $step instanceof Step) {
            return false;
        }

        return $user->isSuperadmin()
            || $step->build->owner_id === $user->id
            || $comment->parent->user_id === $user->id;
    }
}
