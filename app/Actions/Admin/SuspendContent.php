<?php

namespace App\Actions\Admin;

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

final class SuspendContent
{
    private const TYPES = [Build::class, Course::class, Playlist::class, Path::class];

    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function suspend(Model $content, User $actor): Model
    {
        $this->assertCanManage($content, $actor);

        if ($content->status !== BuildStatus::Published) {
            throw new InvalidArgumentException('Only published content can be suspended.');
        }

        $content->forceFill(['status' => BuildStatus::Suspended])->save();

        $this->audit->handle($actor, 'content.suspended', $content, [
            'title' => $content->title,
        ]);

        return $content->refresh();
    }

    public function restore(Model $content, User $actor): Model
    {
        $this->assertCanManage($content, $actor);

        if ($content->status !== BuildStatus::Suspended) {
            throw new InvalidArgumentException('This content is not suspended.');
        }

        $content->forceFill([
            'status' => BuildStatus::Published,
            'published_at' => $content->published_at ?? now(),
        ])->save();

        $this->audit->handle($actor, 'content.restored', $content, [
            'title' => $content->title,
        ]);

        return $content->refresh();
    }

    private function assertCanManage(Model $content, User $actor): void
    {
        if (! $actor->isSuperadmin()) {
            throw new InvalidArgumentException('Only the superadmin can suspend or restore content.');
        }

        if (! in_array($content::class, self::TYPES, true)) {
            throw new InvalidArgumentException('That content type cannot be suspended.');
        }
    }
}
