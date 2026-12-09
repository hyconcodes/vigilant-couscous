<?php

namespace Database\Factories;

use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\Build;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => ActivityType::BuildCompleted,
            'subject_type' => Build::class,
            'subject_id' => Build::factory()->published(),
            'metadata' => null,
        ];
    }
}
