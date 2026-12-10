<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Playlist;
use App\Models\User;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishPlaylist
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Playlist $playlist, ?User $actor = null): Playlist
    {
        $errors = $this->checklist->forPlaylist($playlist);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $actor ??= auth()->user();
        $needsReview = $actor !== null && ! $actor->isSuperadmin();

        $playlist->forceFill([
            'status' => $needsReview ? BuildStatus::PendingReview : BuildStatus::Published,
            'published_at' => $needsReview ? $playlist->published_at : ($playlist->published_at ?? now()),
            'submitted_at' => $needsReview ? now() : null,
            'reviewed_at' => null,
            'reviewed_by' => null,
            'review_note' => null,
        ])->save();

        return $playlist->refresh();
    }
}
