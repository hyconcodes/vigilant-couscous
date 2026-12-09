<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Models\GatewayProduct;
use App\Services\Payments\BachsGateway;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

final class EnsureGatewayProduct
{
    public function __construct(private readonly BachsGateway $gateway) {}

    public function handle(Model $sellable, Currency $currency, int $amountMinor): string
    {
        $existing = GatewayProduct::query()
            ->where('provider', 'bachs')
            ->where('sellable_type', $sellable->getMorphClass())
            ->where('sellable_id', $sellable->getKey())
            ->where('currency', $currency->value)
            ->where('amount_minor', $amountMinor)
            ->first();

        if ($existing) {
            return $existing->product_id;
        }

        if (! $this->gateway->isConfigured()) {
            throw new RuntimeException('Payments are not configured yet.');
        }

        $productId = $this->gateway->createProduct(
            (string) ($sellable->getAttribute('title') ?? $sellable->getAttribute('name')),
            (string) ($sellable->getAttribute('summary') ?? $sellable->getAttribute('description') ?? ''),
            $currency,
            $amountMinor,
            [
                'sellable_type' => $sellable->getMorphClass(),
                'sellable_id' => $sellable->getKey(),
                'currency' => $currency->value,
            ],
        );

        GatewayProduct::query()->create([
            'provider' => 'bachs',
            'sellable_type' => $sellable->getMorphClass(),
            'sellable_id' => $sellable->getKey(),
            'currency' => $currency,
            'amount_minor' => $amountMinor,
            'product_id' => $productId,
        ]);

        return $productId;
    }
}
