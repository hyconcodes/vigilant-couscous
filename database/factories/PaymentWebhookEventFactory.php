<?php

namespace Database\Factories;

use App\Models\PaymentWebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentWebhookEvent>
 */
class PaymentWebhookEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider' => 'bachs',
            'provider_event_id' => 'evt_'.fake()->unique()->bothify('????????????????'),
            'event_type' => 'checkout.completed',
            'payload' => [],
        ];
    }
}
