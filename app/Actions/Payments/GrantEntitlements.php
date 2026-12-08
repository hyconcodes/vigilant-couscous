<?php

namespace App\Actions\Payments;

use App\Enums\EntitlementSource;
use App\Models\Entitlement;
use App\Models\Order;
use App\Services\Payments\ContentGraph;

final class GrantEntitlements
{
    public function __construct(private readonly ContentGraph $graph) {}

    public function handle(Order $order): void
    {
        foreach ($order->items as $item) {
            $sellable = $item->sellable;

            if (! $sellable) {
                continue;
            }

            foreach ($this->graph->includedSellables($sellable) as $included) {
                Entitlement::query()->updateOrCreate(
                    [
                        'user_id' => $order->user_id,
                        'sellable_type' => $included->getMorphClass(),
                        'sellable_id' => $included->getKey(),
                    ],
                    [
                        'source' => EntitlementSource::Purchase,
                        'order_id' => $order->id,
                        'granted_at' => now(),
                        'revoked_at' => null,
                    ],
                );
            }
        }
    }
}
