<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WithdrawalRequest>
 */
class WithdrawalRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->mentor(),
            'currency' => Currency::Ngn,
            'amount_minor' => 500000,
            'status' => WithdrawalStatus::Pending,
        ];
    }
}
