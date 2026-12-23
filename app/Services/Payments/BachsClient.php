<?php

namespace App\Services\Payments;

use App\Enums\Currency;
use App\Models\Order;
use App\Support\MoneyFormatter;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class BachsClient implements BachsGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.bachs.api_key')) && filled(config('services.bachs.base_url'));
    }

    public function environment(): string
    {
        $base = strtolower((string) config('services.bachs.base_url'));
        $key = strtolower((string) config('services.bachs.api_key'));

        if (str_contains($base, 'sandbox') || str_contains($key, 'sandbox')) {
            return 'sandbox';
        }

        return 'live';
    }

    /**
     * @param  list<string>  $productIds
     * @return array{checkout_id: string, checkout_url: string, reference?: string|null}
     */
    public function createCheckoutSession(Order $order, array $productIds): array
    {
        $this->ensureConfigured();

        $response = $this->request()->post('/v1/checkout-sessions', [
            'customer' => [
                'email' => $order->user->email,
                'name' => $order->user->name,
            ],
            'product_cart' => array_map(fn (string $productId): array => ['product_id' => $productId], $productIds),
            'payment_method_types' => $this->paymentMethods($order->currency),
            'success_url' => route('checkout.show', $order),
            'cancel_url' => route('checkout.show', $order),
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Bachs could not create the checkout session: '.$this->errorMessage($response->json(), $response->status()));
        }

        $data = $response->json();

        if (! isset($data['checkout_id'], $data['checkout_url'])) {
            throw new RuntimeException('Bachs returned an incomplete checkout session.');
        }

        return [
            'checkout_id' => (string) $data['checkout_id'],
            'checkout_url' => (string) $data['checkout_url'],
            'reference' => isset($data['reference']) ? (string) $data['reference'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function retrieveCheckoutSession(string $checkoutId): array
    {
        $this->ensureConfigured();

        $response = $this->request()->get('/v1/checkout-sessions/'.urlencode($checkoutId));

        if ($response->failed()) {
            throw new RuntimeException('Bachs could not retrieve the checkout session: '.$this->errorMessage($response->json(), $response->status()));
        }

        return (array) $response->json();
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function createProduct(
        string $name,
        string $description,
        Currency $currency,
        int $amountMinor,
        array $metadata = [],
    ): string {
        $this->ensureConfigured();

        $response = $this->request()->post('/v1/products', [
            'name' => $name,
            'description' => $description,
            'price' => [
                'currency' => $currency->value,
                'amount' => $this->apiAmount($amountMinor, $currency),
            ],
            'metadata' => $metadata,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Bachs could not create the product: '.$this->errorMessage($response->json(), $response->status()));
        }

        $data = $response->json();

        if (! isset($data['id'])) {
            throw new RuntimeException('Bachs returned an incomplete product.');
        }

        return (string) $data['id'];
    }

    /**
     * Provisional: HMAC-SHA256 hex digest of the raw body. Isolated here so it can
     * be replaced when Bachs confirms the exact signature scheme.
     */
    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) config('services.bachs.webhook_secret');

        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $candidate = $signature;

        if (str_contains($candidate, '=')) {
            foreach (explode(',', $candidate) as $part) {
                [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

                if ($key !== null && in_array(trim($key), ['v1', 'sha256', 'signature'], true) && $value !== null) {
                    $candidate = trim($value);

                    break;
                }
            }
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $candidate);
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.bachs.base_url'), '/'))
            ->withToken((string) config('services.bachs.api_key'))
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /**
     * @return list<string>
     */
    private function paymentMethods(Currency $currency): array
    {
        $configured = config('services.bachs.payment_methods', []);

        if (is_array($configured) && $configured !== []) {
            return array_values($configured);
        }

        return [$this->paymentMethod($currency)];
    }

    private function paymentMethod(Currency $currency): string
    {
        return match ($currency) {
            Currency::Ngn => 'NGN_BANK_TRANSFER',
            Currency::Usd => 'USD_CARD',
        };
    }

    private function apiAmount(int $amountMinor, Currency $currency): string
    {
        $major = MoneyFormatter::toMajor($amountMinor, $currency);

        return str_contains($major, '.') ? $major : $major.'.00';
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Payments are not configured yet.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    private function errorMessage(?array $body, int $status): string
    {
        $detail = is_array($body) ? ($body['detail'] ?? $body['error_code'] ?? null) : null;

        return $detail ? $detail.' (HTTP '.$status.')' : 'HTTP '.$status;
    }
}
