<?php

namespace App\Actions\Content;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\Slug;

final class CreateTopic
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $actor, string $name, ?int $parentId = null): Topic
    {
        $name = trim($name);
        $topic = Topic::query()->create([
            'name' => $name,
            'slug' => Slug::unique($name, 'topics'),
            'parent_id' => $parentId,
            'position' => (int) Topic::query()->max('position') + 1,
        ]);

        $this->audit->handle($actor, 'topic.created', $topic, ['name' => $topic->name]);

        return $topic;
    }
}
