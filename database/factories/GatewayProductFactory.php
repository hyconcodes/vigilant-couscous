<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Build;
use App\Models\GatewayProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GatewayProduct>
 */
class GatewayProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider' => 'bachs',
            'sellable_type' => Build::class,
            'sellable_id' => Build::factory()->published(),
            'currency' => Currency::Ngn,
            'amount_minor' => 1250000,
            'product_id' => 'prod_'.fake()->unique()->bothify('????????????'),
        ];
    }
}
