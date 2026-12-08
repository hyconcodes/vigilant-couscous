<?php

namespace App\Http\Controllers;

use App\Actions\Payments\RecordWebhookEvent;
use App\Jobs\ProcessBachsWebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class BachsWebhookController extends Controller
{
    public function __invoke(Request $request, RecordWebhookEvent $record): JsonResponse
    {
        try {
            $event = $record->handle(
                $request->json()->all(),
                $request->header('X-Bachs-Signature'),
                $request->getContent(),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 400);
        }

        if (! $event->isProcessed()) {
            try {
                ProcessBachsWebhookEvent::dispatch($event->id);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return response()->json(['received' => true]);
    }
}
