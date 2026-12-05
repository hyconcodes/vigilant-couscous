<?php

namespace Database\Factories;

use App\Models\Path;
use App\Models\PathPhase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PathPhase>
 */
class PathPhaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'path_id' => Path::factory(),
            'position' => 1,
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
        ];
    }
}
