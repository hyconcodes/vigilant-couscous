<?php

namespace Database\Factories;

use App\Models\Build;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'sellable_type' => Build::class,
            'sellable_id' => Build::factory()->published(),
            'publisher_id' => User::factory()->mentor(),
            'unit_price_minor' => 1250000,
            'commission_bps' => 1500,
            'commission_minor' => 187500,
            'publisher_earning_minor' => 1062500,
        ];
    }
}
