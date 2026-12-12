<?php

namespace Database\Factories;

use App\Enums\ThemePreference;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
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
            'headline' => fake()->sentence(6),
            'bio' => fake()->paragraph(),
            'links' => [
                ['label' => 'Portfolio', 'url' => fake()->url()],
            ],
            'theme' => ThemePreference::System,
            'terms_accepted_at' => now(),
            'terms_version' => config('legal.terms_version'),
            'avatar_source' => null,
        ];
    }
}
