<?php

namespace Database\Factories;

use App\Enums\ShowcaseStatus;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Showcase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Showcase>
 */
class ShowcaseFactory extends Factory
{
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(4, true));

        return [
            'user_id' => User::factory(),
            'build_id' => Build::factory()->published(),
            'slug' => fake()->unique()->slug(4),
            'title' => $title,
            'summary_final' => fake()->paragraph(),
            'skills' => ['HTML', 'CSS'],
            'challenges' => fake()->paragraph(),
            'evidence_links' => [],
            'screenshots' => [],
            'visibility' => Visibility::Public,
            'status' => ShowcaseStatus::Published,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShowcaseStatus::Draft,
            'visibility' => null,
            'published_at' => null,
        ]);
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes): array => [
            'visibility' => Visibility::Private,
        ]);
    }

    public function unlisted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'visibility' => Visibility::Unlisted,
        ]);
    }
}
