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

final class ApproveContent
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(Model $content, User $reviewer, ?string $note = null): Model
    {
        if (! $reviewer->isSuperadmin()) {
            throw new InvalidArgumentException('Only the superadmin can approve content.');
        }

        if (! in_array($content::class, [Build::class, Course::class, Playlist::class, Path::class], true)) {
            throw new InvalidArgumentException('That content type cannot be reviewed.');
        }

        if ($content->status !== BuildStatus::PendingReview) {
            throw new InvalidArgumentException('This content is not waiting for review.');
        }

        $content->forceFill([
            'status' => BuildStatus::Published,
            'published_at' => $content->published_at ?? now(),
            'reviewed_at' => now(),
            'reviewed_by' => $reviewer->id,
            'review_note' => $note,
        ])->save();

        $this->audit->handle($reviewer, 'content.approved', $content, [
            'title' => $content->title,
            'note' => $note,
        ]);

        return $content->refresh();
    }
}
