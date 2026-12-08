<?php

namespace Database\Factories;

use App\Models\PayoutAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayoutAccount>
 */
class PayoutAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->mentor(),
            'bank_name' => 'Guaranty Trust Bank',
            'bank_code' => '058',
            'account_number' => '0123456789',
            'account_name' => fake()->name(),
        ];
    }
}
