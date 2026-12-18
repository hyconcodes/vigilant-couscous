<?php

namespace Database\Factories;

use App\Models\BethConversation;
use App\Models\Build;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BethConversation>
 */
class BethConversationFactory extends Factory
{
    public function definition(): array
    {
        $build = Build::factory();

        return [
            'user_id' => User::factory(),
            'build_id' => $build,
            'step_id' => null,
            'title' => Str::limit(fake()->sentence(5), 70, ''),
            'build_title' => fake()->sentence(4),
            'step_title' => fake()->sentence(3),
            'last_message_at' => now(),
        ];
    }
}
