<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        $value = fake()->numberBetween(1, 12);

        return [
            'name' => Str::title(fake()->unique()->words(2, true)),
            'slug' => fake()->unique()->slug(3),
            'description' => 'Full access to every Praxcamp Build, Course, Playlist and Path.',
            'duration_unit' => 'month',
            'duration_value' => $value,
            'price_ngn_minor' => 2500000,
            'price_usd_minor' => 1500,
            'is_active' => true,
            'sort_order' => 1,
        ];
    }
}
