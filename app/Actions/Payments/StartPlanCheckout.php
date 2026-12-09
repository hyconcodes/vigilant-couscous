<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class StartPlanCheckout
{
    public function __construct(
        private readonly CreatePlanOrder $createOrder,
        private readonly EnsureGatewayProduct $ensureProduct,
        private readonly BachsGateway $gateway,
    ) {}

    public function handle(User $user, Plan $plan, Currency $currency): Order
    {
        if (! $this->gateway->isConfigured()) {
            throw new RuntimeException('Payments are not configured yet.');
        }

        $order = $this->createOrder->handle($user, $plan, $currency);

        try {
            $productId = $this->ensureProduct->handle($plan, $currency, $order->total_minor);
            $session = $this->gateway->createCheckoutSession($order, [$productId]);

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

        return $order->refresh()->load(['plan', 'user']);
    }
}
