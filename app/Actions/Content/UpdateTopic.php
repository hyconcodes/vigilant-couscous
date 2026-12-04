<?php

namespace App\Actions\Content;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\Slug;

final class UpdateTopic
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $actor, Topic $topic, string $name): Topic
    {
        $name = trim($name);

        $topic->fill([
            'name' => $name,
            'slug' => Slug::unique($name, 'topics', $topic->id),
        ])->save();

        $this->audit->handle($actor, 'topic.updated', $topic, ['name' => $topic->name]);

        return $topic->refresh();
    }
}
