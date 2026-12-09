<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Showcase;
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

        $commentable = $comment->commentable;

        if ($commentable instanceof Step) {
            return $user->isSuperadmin()
                || $commentable->build->owner_id === $user->id
                || $comment->parent->user_id === $user->id;
        }

        if ($commentable instanceof Showcase) {
            return $user->isSuperadmin()
                || $commentable->user_id === $user->id
                || $comment->parent->user_id === $user->id;
        }

        return false;
    }
}
