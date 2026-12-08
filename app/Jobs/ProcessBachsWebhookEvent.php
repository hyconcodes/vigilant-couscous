<?php

namespace App\Jobs;

use App\Actions\Payments\ConfirmCheckoutSession;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentWebhookEvent;
use App\Services\Payments\BachsGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class ProcessBachsWebhookEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public int $eventId) {}

    public function handle(ConfirmCheckoutSession $confirm, BachsGateway $gateway): void
    {
        $event = PaymentWebhookEvent::query()->find($this->eventId);

        if (! $event || $event->isProcessed()) {
            return;
        }

        try {
            $this->process($event, $confirm, $gateway);

            $event->forceFill([
                'processed_at' => now(),
                'error' => null,
            ])->save();
        } catch (Throwable $exception) {
            $event->forceFill(['error' => mb_substr($exception->getMessage(), 0, 1000)])->save();

            throw $exception;
        }
    }

    private function process(PaymentWebhookEvent $event, ConfirmCheckoutSession $confirm, BachsGateway $gateway): void
    {
        $type = (string) ($event->event_type ?? '');
        $payload = $event->payload;
        $checkoutId = $this->checkoutId($payload);

        if ($type === 'refund.paid') {
            $event->forceFill(['error' => 'Refund automation is pending the refund policy decision.'])->save();

            return;
        }

        if ($checkoutId === null) {
            throw new RuntimeException('Webhook payload is missing a checkout id.');
        }

        $order = Order::query()->where('gateway_reference', $checkoutId)->first();

        if (! $order) {
            throw new RuntimeException('No order matches checkout '.$checkoutId.'.');
        }

        if (in_array($type, ['collection.failed', 'checkout.failed', 'payment.failed'], true)) {
            $order->forceFill([
                'status' => OrderStatus::Failed,
                'failure_reason' => 'The payment did not complete.',
            ])->save();

            return;
        }

        if (! in_array($type, ['checkout.completed', 'collection.succeeded', 'payment.succeeded'], true)) {
            return;
        }

        $session = $gateway->retrieveCheckoutSession($checkoutId);
        $status = $confirm->handle($order, $session);

        if ($status === OrderStatus::Pending) {
            throw new RuntimeException('Bachs has not confirmed this checkout as paid yet.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function checkoutId(array $payload): ?string
    {
        $data = $payload['data'] ?? [];

        $candidates = [
            $data['checkout_id'] ?? null,
            $data['checkout']['id'] ?? null,
            $data['id'] ?? null,
            $payload['entity_id'] ?? null,
            $payload['checkout_id'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '') {
                return $candidate;
            }
        }

        return null;
    }
}
