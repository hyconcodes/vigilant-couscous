<?php

namespace Database\Factories;

use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'answers' => [
                'goal' => 'build_project',
                'level' => 'beginner',
                'topics' => [],
                'weekly_time' => '3_5',
                'device' => 'laptop',
            ],
            'completed_at' => now(),
        ];
    }
}
