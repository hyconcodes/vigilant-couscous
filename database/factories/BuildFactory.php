<?php

namespace Database\Factories;

use App\Enums\AccessType;
use App\Enums\BuildOrigin;
use App\Enums\BuildStatus;
use App\Enums\Currency;
use App\Enums\Level;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Price;
use App\Models\Step;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Build>
 */
class BuildFactory extends Factory
{
    public function definition(): array
    {
        return [
            'owner_id' => User::factory()->mentor(),
            'origin' => BuildOrigin::Mentor,
            'title' => Str::title(fake()->unique()->words(4, true)),
            'slug' => fake()->unique()->slug(4),
            'summary' => fake()->paragraph(),
            'level' => fake()->randomElement(Level::values()),
            'topic_id' => Topic::factory(),
            'access' => AccessType::Free,
            'status' => BuildStatus::Draft,
            'visibility' => Visibility::Public,
            'ai_assisted' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BuildStatus::Published,
            'published_at' => now(),
        ]);
    }

    public function paid(int $amountMinor = 1250000): static
    {
        return $this->state(fn (array $attributes): array => [
            'access' => AccessType::Paid,
        ])->afterCreating(function (Build $build) use ($amountMinor): void {
            Price::query()->create([
                'sellable_type' => Build::class,
                'sellable_id' => $build->id,
                'currency' => Currency::Ngn,
                'amount_minor' => $amountMinor,
            ]);
        });
    }

    public function withSteps(int $count = 2): static
    {
        return $this->afterCreating(function (Build $build) use ($count): void {
            for ($position = 1; $position <= $count; $position++) {
                Step::factory()->for($build)->create([
                    'position' => $position,
                    'title' => 'Step '.$position,
                ]);
            }
        });
    }
}
