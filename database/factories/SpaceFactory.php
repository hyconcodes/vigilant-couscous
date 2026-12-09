<?php

namespace Database\Factories;

use App\Models\Space;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Space>
 */
class SpaceFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(3, true));

        return [
            'name' => $name,
            'slug' => fake()->unique()->slug(3),
            'description' => fake()->sentence(12),
            'topic_id' => Topic::factory(),
            'created_by' => User::factory()->superadmin(),
            'is_active' => true,
        ];
    }
}
