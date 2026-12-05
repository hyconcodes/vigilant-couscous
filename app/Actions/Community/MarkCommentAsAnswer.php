<?php

namespace App\Actions\Community;

use App\Models\Comment;
use InvalidArgumentException;

final class MarkCommentAsAnswer
{
    public function handle(Comment $comment): Comment
    {
        if (! $comment->parent_id) {
            throw new InvalidArgumentException('Only a reply can be marked as an answer.');
        }

        $parent = $comment->parent;

        if (! $parent?->is_question) {
            throw new InvalidArgumentException('This reply is not under a question.');
        }

        Comment::query()
            ->where('parent_id', $comment->parent_id)
            ->update(['is_answer' => false]);

        $comment->forceFill(['is_answer' => true])->save();

        return $comment->refresh();
    }
}
