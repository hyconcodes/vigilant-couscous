<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Path;
use App\Models\User;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishPath
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Path $path, ?User $actor = null): Path
    {
        $errors = $this->checklist->forPath($path);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $actor ??= auth()->user();
        $needsReview = $actor !== null && ! $actor->isSuperadmin();

        $path->forceFill([
            'status' => $needsReview ? BuildStatus::PendingReview : BuildStatus::Published,
            'published_at' => $needsReview ? $path->published_at : ($path->published_at ?? now()),
            'submitted_at' => $needsReview ? now() : null,
            'reviewed_at' => null,
            'reviewed_by' => null,
            'review_note' => null,
        ])->save();

        return $path->refresh();
    }
}
