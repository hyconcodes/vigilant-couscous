<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Playlist;

final class UnpublishPlaylist
{
    public function handle(Playlist $playlist): Playlist
    {
        $playlist->forceFill(['status' => BuildStatus::Unpublished])->save();

        return $playlist->refresh();
    }
}
