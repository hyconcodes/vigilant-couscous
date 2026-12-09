<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Space;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Thread>
 */
class ThreadFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(5, true));

        return [
            'space_id' => Space::factory(),
            'user_id' => User::factory(),
            'title' => $title,
            'slug' => fake()->unique()->slug(6),
            'body' => fake()->paragraphs(2, true),
            'status' => PostStatus::Published,
            'is_pinned' => false,
            'last_activity_at' => now(),
        ];
    }
}
