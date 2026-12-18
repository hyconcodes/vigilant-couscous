<?php

namespace Database\Factories;

use App\Enums\OtpPurpose;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<EmailOtp>
 */
class EmailOtpFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email' => fake()->unique()->safeEmail(),
            'purpose' => OtpPurpose::EmailVerification,
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(10),
            'consumed_at' => null,
            'attempts' => 0,
        ];
    }
}
