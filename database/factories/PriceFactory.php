<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Build;
use App\Models\Price;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Price>
 */
class PriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sellable_type' => Build::class,
            'sellable_id' => Build::factory(),
            'currency' => Currency::Ngn,
            'amount_minor' => 1250000,
        ];
    }
}
