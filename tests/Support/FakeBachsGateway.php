<?php

namespace Tests\Support;

use App\Enums\Currency;
use App\Models\Order;
use App\Services\Payments\BachsGateway;
use Illuminate\Support\Str;

final class FakeBachsGateway implements BachsGateway
{
    public bool $configured = true;

    public string $webhookSecret = 'test-secret';

    /** @var array<string, array<string, mixed>> */
    public array $sessionResponses = [];

    /** @var list<array<string, mixed>> */
    public array $createdProducts = [];

    /** @var list<array<string, mixed>> */
    public array $createdSessions = [];

    public function createCheckoutSession(Order $order, array $productIds): array
    {
        $checkoutId = 'chk_test_'.Str::lower(Str::random(12));

        $this->createdSessions[] = [
            'order_id' => $order->id,
            'product_ids' => $productIds,
        ];

        $this->sessionResponses[$checkoutId] = [
            'checkout_id' => $checkoutId,
            'status' => 'completed',
            'payment_status' => 'succeeded',
            'amount' => (string) $order->total_minor,
            'currency' => $order->currency->value,
        ];

        return [
            'checkout_id' => $checkoutId,
            'checkout_url' => 'https://checkout.bachs.io/test/'.$checkoutId,
            'reference' => 'order_'.$order->id,
        ];
    }

    public function retrieveCheckoutSession(string $checkoutId): array
    {
        return $this->sessionResponses[$checkoutId] ?? [
            'checkout_id' => $checkoutId,
            'status' => 'completed',
            'payment_status' => 'succeeded',
        ];
    }

    public function createProduct(
        string $name,
        string $description,
        Currency $currency,
        int $amountMinor,
        array $metadata = [],
    ): string {
        $productId = 'prod_test_'.Str::lower(Str::random(12));

        $this->createdProducts[] = [
            'id' => $productId,
            'name' => $name,
            'currency' => $currency->value,
            'amount_minor' => $amountMinor,
            'metadata' => $metadata,
        ];

        return $productId;
    }

    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        return $signature !== null
            && hash_equals(hash_hmac('sha256', $payload, $this->webhookSecret), $signature);
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }
}
