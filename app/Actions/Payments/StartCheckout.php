<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\Payments\BachsGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class StartCheckout
{
    public function __construct(
        private readonly CreateOrder $createOrder,
        private readonly EnsureGatewayProduct $ensureProduct,
        private readonly BachsGateway $gateway,
    ) {}

    /**
     * @param  list<Model>  $sellables
     */
    public function handle(User $user, array $sellables, Currency $currency): Order
    {
        if (! $this->gateway->isConfigured()) {
            throw new RuntimeException('Payments are not configured yet.');
        }

        $order = $this->createOrder->handle($user, $sellables, $currency);

        try {
            $productIds = $order->items->map(fn ($item): string => $this->ensureProduct->handle(
                $item->sellable,
                $order->currency,
                $item->unit_price_minor,
            ))->values()->all();

            $session = $this->gateway->createCheckoutSession($order, $productIds);

            $order->forceFill([
                'gateway_reference' => $session['checkout_id'],
                'gateway_checkout_url' => $session['checkout_url'],
            ])->save();
        } catch (Throwable $exception) {
            DB::transaction(function () use ($order, $exception): void {
                $order->forceFill([
                    'status' => OrderStatus::Failed,
                    'failure_reason' => mb_substr($exception->getMessage(), 0, 250),
                ])->save();
            });

            throw $exception;
        }

        return $order->refresh();
    }
}
