<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentWebhookEvent;
use App\Services\Payments\BachsGateway;
use RuntimeException;

final class ProcessBachsWebhook
{
    public function __construct(
        private readonly BachsGateway $gateway,
        private readonly ConfirmPassPayment $confirmPayment,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(PaymentWebhookEvent $event, array $payload): void
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        if ($event->event_type === 'checkout.completed') {
            $this->completeCheckout($data);

            return;
        }

        if ($event->event_type === 'checkout.expired') {
            $this->expireCheckout($data);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function completeCheckout(array $data): void
    {
        $checkoutId = $this->checkoutId($data);

        if (! $checkoutId) {
            throw new RuntimeException('The checkout.completed event has no checkout id.');
        }

        $order = Order::query()->where('gateway_reference', $checkoutId)->first();

        if (! $order) {
            throw new RuntimeException('No order matches checkout '.$checkoutId.'.');
        }

        $session = $this->gateway->retrieveCheckoutSession($checkoutId);
        $order = $this->confirmPayment->handle($order, $session);

        if ($order->isPending()) {
            throw new RuntimeException('Bachs has not confirmed the payment yet.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function expireCheckout(array $data): void
    {
        $checkoutId = $this->checkoutId($data);

        if (! $checkoutId) {
            return;
        }

        Order::query()
            ->where('gateway_reference', $checkoutId)
            ->where('status', OrderStatus::Pending->value)
            ->update(['status' => OrderStatus::Expired->value]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function checkoutId(array $data): ?string
    {
        foreach (['checkout_id', 'checkoutId'] as $key) {
            if (is_string($data[$key] ?? null) && $data[$key] !== '') {
                return $data[$key];
            }
        }

        if (is_array($data['checkout'] ?? null)) {
            foreach (['checkout_id', 'id'] as $key) {
                if (is_string($data['checkout'][$key] ?? null) && $data['checkout'][$key] !== '') {
                    return $data['checkout'][$key];
                }
            }
        }

        if (is_string($data['id'] ?? null) && str_starts_with($data['id'], 'chk_')) {
            return $data['id'];
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->checkoutId($value);

                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }
}
