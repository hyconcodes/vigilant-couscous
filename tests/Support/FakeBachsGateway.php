<?php

namespace Tests\Support;

use App\Enums\Currency;
use App\Models\Order;
use App\Services\Payments\BachsGateway;

final class FakeBachsGateway implements BachsGateway
{
    public bool $configured = true;

    public bool $signatureValid = true;

    public string $environment = 'sandbox';

    public int $checkoutCounter = 0;

    public int $productCounter = 0;

    /** @var array{payload: string, signature: ?string, signatureV2: ?string, timestamp: ?string}|null */
    public ?array $lastSignature = null;

    /** @var list<array{order_id: int, product_ids: list<string>}> */
    public array $checkoutSessions = [];

    /** @var array<string, array<string, mixed>> */
    public array $sessions = [];

    public function createCheckoutSession(Order $order, array $productIds): array
    {
        $this->checkoutCounter++;
        $checkoutId = 'chk_test_'.$this->checkoutCounter;

        $this->checkoutSessions[] = [
            'order_id' => $order->id,
            'product_ids' => $productIds,
        ];

        return [
            'checkout_id' => $checkoutId,
            'checkout_url' => 'https://checkout.bachs.test/'.$checkoutId,
            'reference' => 'order_'.$order->id,
        ];
    }

    public function retrieveCheckoutSession(string $checkoutId): array
    {
        return $this->sessions[$checkoutId] ?? [
            'checkout_id' => $checkoutId,
            'status' => 'open',
            'payment_status' => 'pending',
            'amount' => '2000.00',
            'currency' => 'NGN',
        ];
    }

    public function createProduct(
        string $name,
        string $description,
        Currency $currency,
        int $amountMinor,
        array $metadata = [],
    ): string {
        $this->productCounter++;

        return 'prod_test_'.$this->productCounter;
    }

    public function verifyWebhookSignature(
        string $payload,
        ?string $signature,
        ?string $signatureV2 = null,
        ?string $timestamp = null,
    ): bool {
        $this->lastSignature = [
            'payload' => $payload,
            'signature' => $signature,
            'signatureV2' => $signatureV2,
            'timestamp' => $timestamp,
        ];

        return $this->signatureValid;
    }

    public function environment(): string
    {
        return $this->environment;
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }
}
