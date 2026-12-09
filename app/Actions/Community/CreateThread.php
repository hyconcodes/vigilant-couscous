<?php

namespace App\Actions\Community;

use App\Enums\PostStatus;
use App\Models\Space;
use App\Models\Thread;
use App\Models\User;
use App\Support\Content\Slug;

final class CreateThread
{
    public function handle(User $user, Space $space, string $title, string $body): Thread
    {
        return Thread::query()->create([
            'space_id' => $space->id,
            'user_id' => $user->id,
            'title' => trim($title),
            'slug' => Slug::unique($title, 'threads'),
            'body' => trim($body),
            'status' => PostStatus::Published,
            'is_pinned' => false,
            'last_activity_at' => now(),
        ]);
    }
}
