<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Models\Order;

final class ExpirePendingOrders
{
    public function handle(): int
    {
        return Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => OrderStatus::Expired->value]);
    }
}
