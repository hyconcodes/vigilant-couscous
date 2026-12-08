<?php

namespace App\Actions\Payments;

use App\Models\PaymentWebhookEvent;
use App\Services\Payments\BachsGateway;
use InvalidArgumentException;

final class RecordWebhookEvent
{
    public function __construct(private readonly BachsGateway $gateway) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(array $payload, ?string $signature, string $rawBody): PaymentWebhookEvent
    {
        if (! $this->gateway->verifyWebhookSignature($rawBody, $signature)) {
            throw new InvalidArgumentException('Invalid webhook signature.');
        }

        $eventId = $payload['id'] ?? $payload['event_id'] ?? null;

        if (! is_string($eventId) || $eventId === '') {
            throw new InvalidArgumentException('Webhook payload is missing an event id.');
        }

        return PaymentWebhookEvent::query()->firstOrCreate(
            ['provider' => 'bachs', 'provider_event_id' => $eventId],
            [
                'event_type' => $payload['type'] ?? $payload['event_type'] ?? null,
                'payload' => $payload,
            ],
        );
    }
}
