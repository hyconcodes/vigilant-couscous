<?php

namespace Database\Factories;

use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiGeneration>
 */
class AiGenerationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kind' => AiGenerationKind::LearnerBuild,
            'input' => ['goal' => 'Build a portfolio'],
            'status' => AiGenerationStatus::Queued,
        ];
    }

    public function succeeded(array $output = []): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AiGenerationStatus::Succeeded,
            'output' => $output,
            'model' => 'test-model',
            'tokens_in' => 100,
            'tokens_out' => 200,
            'latency_ms' => 500,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AiGenerationStatus::Failed,
            'error' => 'Generation failed.',
        ]);
    }
}
