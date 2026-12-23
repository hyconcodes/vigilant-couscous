<?php

namespace App\Services\Payments;

use App\Enums\Currency;
use App\Models\Order;

interface BachsGateway
{
    /**
     * @param  list<string>  $productIds
     * @return array{checkout_id: string, checkout_url: string, reference?: string|null}
     */
    public function createCheckoutSession(Order $order, array $productIds): array;

    /**
     * @return array<string, mixed>
     */
    public function retrieveCheckoutSession(string $checkoutId): array;

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function createProduct(
        string $name,
        string $description,
        Currency $currency,
        int $amountMinor,
        array $metadata = [],
    ): string;

    public function verifyWebhookSignature(string $payload, ?string $signature): bool;

    /**
     * The Bachs environment currently configured: "sandbox" or "live".
     */
    public function environment(): string;

    public function isConfigured(): bool;
}
