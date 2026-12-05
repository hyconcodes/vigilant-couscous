<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Models\Path;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\Slug;

final class CreatePath
{
    /**
     * @param  array{title: string, summary?: string|null, goal?: string|null, level?: string|null, topic_id: int, access?: string|null}  $data
     */
    public function handle(User $owner, array $data): Path
    {
        $topic = Topic::query()->findOrFail($data['topic_id']);
        $title = trim($data['title']);

        return Path::query()->create([
            'owner_id' => $owner->id,
            'title' => $title,
            'slug' => Slug::unique($title, 'paths'),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'goal' => trim((string) ($data['goal'] ?? '')),
            'level' => Level::tryFrom($data['level'] ?? '') ?? Level::Beginner,
            'topic_id' => $topic->id,
            'access' => AccessType::tryFrom($data['access'] ?? '') ?? AccessType::Free,
            'status' => BuildStatus::Draft,
        ]);
    }
}
