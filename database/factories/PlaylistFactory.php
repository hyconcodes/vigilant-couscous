<?php

namespace Database\Factories;

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Models\Playlist;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Playlist>
 */
class PlaylistFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->mentor(),
            'title' => Str::title(fake()->unique()->words(4, true)),
            'slug' => fake()->unique()->slug(4),
            'summary' => fake()->paragraph(),
            'description' => fake()->paragraph(),
            'topic_id' => Topic::factory(),
            'level' => fake()->randomElement(Level::values()),
            'access' => AccessType::Free,
            'status' => BuildStatus::Draft,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BuildStatus::Published,
            'published_at' => now(),
        ]);
    }
}
