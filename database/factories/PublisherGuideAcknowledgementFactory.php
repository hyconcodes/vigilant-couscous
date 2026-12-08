<?php

namespace Database\Factories;

use App\Enums\PublisherGuideResponse;
use App\Models\PublisherGuideAcknowledgement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublisherGuideAcknowledgement>
 */
class PublisherGuideAcknowledgementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->mentor(),
            'status' => PublisherGuideResponse::Agreed,
            'version' => 'v1',
            'acknowledged_at' => now(),
        ];
    }
}
