<?php

namespace App\Actions\Content;

use App\Models\Playlist;

final class DeletePlaylist
{
    public function handle(Playlist $playlist): void
    {
        $playlist->delete();
    }
}
