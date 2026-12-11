<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => Str::title(fake()->unique()->words(2, true)),
            'slug' => fake()->unique()->slug(3),
            'description' => 'Full access to every published item.',
            'duration_hours' => 24,
            'is_active' => true,
            'is_highlighted' => false,
            'sort_order' => 1,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Plan $plan): void {
            PlanPrice::factory()->for($plan)->create([
                'currency' => Currency::Ngn,
                'amount_minor' => 200000,
            ]);
        });
    }
}
