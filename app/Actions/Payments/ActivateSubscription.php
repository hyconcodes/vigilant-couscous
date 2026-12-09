<?php

namespace App\Actions\Payments;

use App\Enums\SubscriptionStatus;
use App\Models\Order;
use App\Models\Subscription;

final class ActivateSubscription
{
    public function handle(Order $order): Subscription
    {
        $plan = $order->plan;

        if (! $plan) {
            throw new \InvalidArgumentException('A subscription needs a plan.');
        }

        $current = $order->user
            ->subscriptions()
            ->active()
            ->latest('ends_at')
            ->first();

        $startsAt = $current?->ends_at->isFuture() ? $current->ends_at : now();

        return Subscription::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'user_id' => $order->user_id,
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'currency' => $order->currency,
                'amount_minor' => $order->total_minor,
                'status' => SubscriptionStatus::Active,
                'starts_at' => $startsAt,
                'ends_at' => $plan->endsAtFrom($startsAt),
            ],
        );
    }
}
