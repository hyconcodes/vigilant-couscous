<?php

namespace App\Actions\Admin;

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class BanUser
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(User $user, User $reviewer, string $reason): User
    {
        if (! $reviewer->isSuperadmin()) {
            throw new InvalidArgumentException('Only the superadmin can ban an account.');
        }

        if ($user->isSuperadmin()) {
            throw new InvalidArgumentException('A superadmin cannot be banned.');
        }

        return DB::transaction(function () use ($user, $reviewer, $reason): User {
            $user->forceFill([
                'banned_at' => now(),
                'banned_reason' => trim($reason),
                'banned_by' => $reviewer->id,
            ])->save();

            foreach ([Build::class, Course::class, Playlist::class, Path::class] as $modelClass) {
                $modelClass::query()
                    ->where('owner_id', $user->id)
                    ->where('status', BuildStatus::Published)
                    ->update(['status' => BuildStatus::Unpublished->value]);

                $modelClass::query()
                    ->where('owner_id', $user->id)
                    ->where('status', BuildStatus::PendingReview)
                    ->update([
                        'status' => BuildStatus::Declined->value,
                        'review_note' => 'Mentor account banned: '.trim($reason),
                        'reviewed_at' => now(),
                        'reviewed_by' => $reviewer->id,
                    ]);
            }

            $this->audit->handle($reviewer, 'user.banned', $user, ['reason' => trim($reason)]);

            return $user->refresh();
        });
    }
}
