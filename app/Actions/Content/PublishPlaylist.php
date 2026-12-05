<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Playlist;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishPlaylist
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Playlist $playlist): Playlist
    {
        $errors = $this->checklist->forPlaylist($playlist);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $playlist->forceFill([
            'status' => BuildStatus::Published,
            'published_at' => $playlist->published_at ?? now(),
        ])->save();

        return $playlist->refresh();
    }
}
