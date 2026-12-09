<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Thread;
use App\Models\ThreadPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ThreadPost>
 */
class ThreadPostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'thread_id' => Thread::factory(),
            'user_id' => User::factory(),
            'body' => fake()->paragraph(),
            'status' => PostStatus::Published,
        ];
    }
}
