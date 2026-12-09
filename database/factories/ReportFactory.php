<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reporter_id' => User::factory(),
            'reportable_type' => Comment::class,
            'reportable_id' => Comment::factory(),
            'reason' => ReportReason::Spam,
            'details' => fake()->sentence(),
            'status' => ReportStatus::Open,
        ];
    }
}
