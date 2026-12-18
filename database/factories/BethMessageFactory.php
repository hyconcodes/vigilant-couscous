<?php

namespace Database\Factories;

use App\Models\BethConversation;
use App\Models\BethMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BethMessage>
 */
class BethMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'beth_conversation_id' => BethConversation::factory(),
            'role' => BethMessage::RoleUser,
            'content' => fake()->sentence(10),
            'prompt' => null,
            'action' => null,
            'selection' => null,
            'ai_generation_id' => null,
        ];
    }

    public function assistant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => BethMessage::RoleAssistant,
            'content' => fake()->paragraph(),
        ]);
    }
}
