<?php

namespace Database\Factories;

use App\Models\Build;
use App\Models\PathItem;
use App\Models\PathPhase;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PathItem>
 */
class PathItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'phase_id' => PathPhase::factory(),
            'itemable_type' => Build::class,
            'itemable_id' => Build::factory()->published(),
            'position' => 1,
            'why' => fake()->sentence(),
        ];
    }
}
