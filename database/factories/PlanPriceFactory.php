<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanPrice>
 */
class PlanPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'currency' => Currency::Ngn,
            'amount_minor' => 200000,
        ];
    }
}
