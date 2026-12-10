<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\User;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishBuild
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Build $build, ?User $actor = null): Build
    {
        $errors = $this->checklist->forBuild($build);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $actor ??= auth()->user();
        $needsReview = $actor !== null && ! $actor->isSuperadmin();

        $build->forceFill([
            'status' => $needsReview ? BuildStatus::PendingReview : BuildStatus::Published,
            'published_at' => $needsReview ? $build->published_at : ($build->published_at ?? now()),
            'submitted_at' => $needsReview ? now() : null,
            'reviewed_at' => null,
            'reviewed_by' => null,
            'review_note' => null,
        ])->save();

        return $build->refresh();
    }
}
