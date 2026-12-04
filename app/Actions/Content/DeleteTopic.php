<?php

namespace App\Actions\Content;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\Topic;
use App\Models\User;

final class DeleteTopic
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $actor, Topic $topic): void
    {
        $this->audit->handle($actor, 'topic.deleted', $topic, ['name' => $topic->name]);

        $topic->delete();
    }
}
