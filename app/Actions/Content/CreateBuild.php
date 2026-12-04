<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\BuildOrigin;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\Slug;

final class CreateBuild
{
    /**
     * @param  array{title: string, summary?: string|null, level?: string|null, topic_id: int, access?: string|null}  $data
     */
    public function handle(User $owner, array $data): Build
    {
        $topic = Topic::query()->findOrFail($data['topic_id']);
        $title = trim($data['title']);

        return Build::query()->create([
            'owner_id' => $owner->id,
            'origin' => BuildOrigin::Mentor,
            'title' => $title,
            'slug' => Slug::unique($title, 'builds'),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'level' => Level::tryFrom($data['level'] ?? '') ?? Level::Beginner,
            'topic_id' => $topic->id,
            'access' => AccessType::tryFrom($data['access'] ?? '') ?? AccessType::Free,
            'status' => BuildStatus::Draft,
            'visibility' => Visibility::Public,
            'ai_assisted' => false,
        ]);
    }
}
