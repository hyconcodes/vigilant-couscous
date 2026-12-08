<?php

namespace Database\Factories;

use App\Enums\EntitlementSource;
use App\Models\Build;
use App\Models\Entitlement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entitlement>
 */
class EntitlementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'sellable_type' => Build::class,
            'sellable_id' => Build::factory()->published(),
            'source' => EntitlementSource::Purchase,
            'granted_at' => now(),
        ];
    }
}
