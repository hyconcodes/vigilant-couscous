<?php

namespace Database\Factories;

use App\Models\Build;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'enrollable_type' => Build::class,
            'enrollable_id' => Build::factory(),
            'started_at' => now(),
        ];
    }
}
