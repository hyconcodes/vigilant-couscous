<?php

namespace Database\Factories;

use App\Enums\AdminEmailStatus;
use App\Models\AdminEmail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminEmail>
 */
class AdminEmailFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subject' => fake()->sentence(6),
            'body_markdown' => fake()->paragraph(),
            'recipients' => [
                ['email' => fake()->unique()->safeEmail(), 'name' => fake()->name()],
            ],
            'recipients_count' => 1,
            'attachments' => [],
            'status' => AdminEmailStatus::Queued,
            'error' => null,
            'sent_at' => null,
        ];
    }
}
