<?php

namespace Database\Factories;

use App\Enums\StepProgressStatus;
use App\Models\Step;
use App\Models\StepProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StepProgress>
 */
class StepProgressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'step_id' => Step::factory(),
            'status' => StepProgressStatus::InProgress,
            'responses' => [],
        ];
    }
}
