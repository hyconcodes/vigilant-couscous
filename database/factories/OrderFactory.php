<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'plan_id' => Plan::factory(),
            'currency' => Currency::Ngn,
            'total_minor' => 200000,
            'amount_minor' => 200000,
            'status' => OrderStatus::Pending,
            'gateway' => 'bachs',
            'gateway_reference' => 'chk_'.fake()->unique()->bothify('??????????'),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Failed,
            'failure_reason' => 'Payment declined.',
        ]);
    }
}
