<?php

namespace App\Http\Controllers;

use App\Actions\Payments\ProcessBachsWebhook;
use App\Models\PaymentWebhookEvent;
use App\Services\Payments\BachsGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class BachsWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        BachsGateway $gateway,
        ProcessBachsWebhook $process,
    ): JsonResponse {
        $raw = $request->getContent();

        if (! $gateway->verifyWebhookSignature(
            $raw,
            $request->header('X-Bachs-Signature'),
            $request->header('X-Bachs-Signature-V2'),
            $request->header('X-Bachs-Timestamp'),
        )) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid JSON.'], 400);
        }

        $eventId = $payload['id'] ?? $payload['event_id'] ?? null;
        $eventType = $payload['type'] ?? $payload['event_type'] ?? null;

        if (! is_string($eventId) || $eventId === '' || ! is_string($eventType) || $eventType === '') {
            return response()->json(['message' => 'Missing event id or type.'], 400);
        }

        $event = PaymentWebhookEvent::query()->firstOrCreate(
            ['provider_event_id' => $eventId],
            [
                'provider' => 'bachs',
                'event_type' => $eventType,
                'payload' => $payload,
            ],
        );

        if ($event->isProcessed()) {
            return response()->json(['received' => true]);
        }

        try {
            $process->handle($event, $payload);

            $event->forceFill([
                'event_type' => $eventType,
                'payload' => $payload,
                'error' => null,
                'processed_at' => now(),
            ])->save();
        } catch (\Throwable $exception) {
            report($exception);

            $event->forceFill(['error' => Str::limit($exception->getMessage(), 1000)])->save();

            return response()->json(['message' => 'Webhook processing failed.'], 500);
        }

        return response()->json(['received' => true]);
    }
}
