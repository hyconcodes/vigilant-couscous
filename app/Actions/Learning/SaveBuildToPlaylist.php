<?php

namespace App\Actions\Learning;

use App\Models\Build;
use App\Models\PersonalPlaylist;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Adds a Build to one of the learner's own playlists, creating the playlist
 * when they type a new title instead of picking an existing one.
 */
final class SaveBuildToPlaylist
{
    public const PLAYLIST_LIMIT = 50;

    public function handle(User $user, Build $build, ?int $playlistId, ?string $newTitle): PersonalPlaylist
    {
        $title = trim((string) $newTitle);
        $playlist = null;

        if ($playlistId !== null) {
            $playlist = $user->personalPlaylists()->find($playlistId);

            if ($playlist === null) {
                throw ValidationException::withMessages([
                    'playlistId' => 'That playlist is not yours.',
                ]);
            }
        } elseif ($title !== '') {
            if (mb_strlen($title) > 80) {
                throw ValidationException::withMessages([
                    'newTitle' => 'Give the playlist a title of 80 characters or fewer.',
                ]);
            }

            if ($user->personalPlaylists()->count() >= self::PLAYLIST_LIMIT) {
                throw ValidationException::withMessages([
                    'newTitle' => 'You have reached '.self::PLAYLIST_LIMIT.' playlists. Delete one first.',
                ]);
            }

            $playlist = $user->personalPlaylists()->create(['title' => $title]);
        } else {
            throw ValidationException::withMessages([
                'playlistId' => 'Pick a playlist or name a new one.',
            ]);
        }

        if (! $playlist->items()->where('build_id', $build->id)->exists()) {
            $position = (int) $playlist->items()->max('position') + 1;

            $playlist->items()->create([
                'build_id' => $build->id,
                'position' => $position,
            ]);
        }

        return $playlist;
    }
}
