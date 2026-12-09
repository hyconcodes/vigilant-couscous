<?php

namespace App\Actions\Community;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\Report;
use App\Models\Thread;
use App\Models\ThreadPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

final class ReportContent
{
    public function handle(User $user, Model $reportable, ReportReason $reason, ?string $details = null): Report
    {
        if ($reportable instanceof Comment && $reportable->user_id === $user->id) {
            throw new InvalidArgumentException('You cannot report your own comment.');
        }

        if ($reportable instanceof Thread && $reportable->user_id === $user->id) {
            throw new InvalidArgumentException('You cannot report your own thread.');
        }

        if ($reportable instanceof ThreadPost && $reportable->user_id === $user->id) {
            throw new InvalidArgumentException('You cannot report your own post.');
        }

        return Report::query()->updateOrCreate(
            [
                'reporter_id' => $user->id,
                'reportable_type' => $reportable->getMorphClass(),
                'reportable_id' => $reportable->getKey(),
            ],
            [
                'reason' => $reason->value,
                'details' => $details !== null ? trim($details) : null,
                'status' => ReportStatus::Open,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'resolution_note' => null,
            ],
        );
    }
}
