<?php

namespace Database\Factories;

use App\Enums\MentorApplicationStatus;
use App\Models\MentorApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MentorApplication>
 */
class MentorApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'pitch' => fake()->paragraph(),
            'expertise' => fake()->sentence(8),
            'sample_links' => [fake()->url()],
            'status' => MentorApplicationStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MentorApplicationStatus::Approved,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MentorApplicationStatus::Rejected,
            'reviewed_at' => now(),
        ]);
    }
}
