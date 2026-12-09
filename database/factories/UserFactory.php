<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\Role;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $username = Str::of(fake()->unique()->userName())
            ->lower()
            ->replaceMatches('/[^a-z0-9_]/', '_')
            ->substr(0, 20)
            ->toString();

        return [
            'name' => fake()->name(),
            'username' => str_pad($username, 3, '_'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Learner,
            'preferred_currency' => Currency::Ngn,
            'country' => 'NG',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function mentor(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Mentor,
        ]);
    }

    public function superadmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Superadmin,
        ]);
    }

    public function withProfile(): static
    {
        return $this->afterCreating(function (User $user): void {
            Profile::factory()->for($user)->create();
        });
    }

    public function subscribed(): static
    {
        return $this->afterCreating(function (User $user): void {
            Subscription::factory()->for($user)->create();
        });
    }
}
