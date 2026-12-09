<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreatePlanOrder
{
    public function handle(User $user, Plan $plan, Currency $currency): Order
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan' => 'That plan is not available.']);
        }

        $amount = $plan->priceFor($currency);

        if (! $amount || $amount <= 0) {
            throw ValidationException::withMessages(['plan' => 'That plan has no '.$currency->value.' price yet.']);
        }

        return DB::transaction(function () use ($user, $plan, $currency, $amount): Order {
            return Order::query()->create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'currency' => $currency,
                'total_minor' => $amount,
                'status' => OrderStatus::Pending,
                'gateway' => 'bachs',
                'expires_at' => now()->addHour(),
            ])->refresh()->load(['plan', 'user']);
        });
    }
}
