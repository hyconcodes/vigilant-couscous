<?php

namespace Database\Factories;

use App\Models\Build;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlaylistItem>
 */
class PlaylistItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'playlist_id' => Playlist::factory(),
            'itemable_type' => Build::class,
            'itemable_id' => Build::factory()->published(),
            'position' => 1,
        ];
    }
}
