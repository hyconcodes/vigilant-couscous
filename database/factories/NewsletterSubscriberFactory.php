<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => null,
            'source' => 'footer',
            'subscribed_at' => now(),
            'unsubscribed_at' => null,
            'ip_address' => '127.0.0.1',
        ];
    }
}
