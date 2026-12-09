<?php

namespace App\Actions\Community;

use App\Enums\PostStatus;
use App\Models\Thread;
use App\Models\ThreadPost;
use App\Models\User;

final class PostThreadReply
{
    public function handle(User $user, Thread $thread, string $body): ThreadPost
    {
        $post = ThreadPost::query()->create([
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'body' => trim($body),
            'status' => PostStatus::Published,
        ]);

        $thread->forceFill(['last_activity_at' => now()])->save();

        return $post;
    }
}
