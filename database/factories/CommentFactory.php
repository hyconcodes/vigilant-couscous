<?php

namespace Database\Factories;

use App\Enums\CommentStatus;
use App\Models\Comment;
use App\Models\Step;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'commentable_type' => Step::class,
            'commentable_id' => Step::factory(),
            'body' => fake()->paragraph(),
            'is_question' => false,
            'is_answer' => false,
            'status' => CommentStatus::Published,
        ];
    }

    public function question(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_question' => true,
        ]);
    }
}
