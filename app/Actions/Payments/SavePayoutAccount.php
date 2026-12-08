<?php

namespace App\Actions\Payments;

use App\Models\PayoutAccount;
use App\Models\User;

final class SavePayoutAccount
{
    /**
     * @param  array{bank_name: string, bank_code?: string|null, account_number: string, account_name: string}  $data
     */
    public function handle(User $user, array $data): PayoutAccount
    {
        return PayoutAccount::query()->updateOrCreate(
            ['user_id' => $user->id],
            $data,
        );
    }
}
