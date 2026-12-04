<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Models\Course;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\Slug;

final class CreateCourse
{
    /**
     * @param  array{title: string, summary?: string|null, level?: string|null, topic_id: int, access?: string|null}  $data
     */
    public function handle(User $owner, array $data): Course
    {
        $topic = Topic::query()->findOrFail($data['topic_id']);
        $title = trim($data['title']);

        return Course::query()->create([
            'owner_id' => $owner->id,
            'title' => $title,
            'slug' => Slug::unique($title, 'courses'),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'level' => Level::tryFrom($data['level'] ?? '') ?? Level::Beginner,
            'topic_id' => $topic->id,
            'access' => AccessType::tryFrom($data['access'] ?? '') ?? AccessType::Free,
            'status' => BuildStatus::Draft,
        ]);
    }
}
