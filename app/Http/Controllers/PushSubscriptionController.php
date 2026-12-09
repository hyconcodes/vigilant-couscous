<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:1024'],
            'key' => ['required', 'string', 'max:255'],
            'token' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:30'],
        ]);

        $request->user()->updatePushSubscription(
            $validated['endpoint'],
            $validated['key'],
            $validated['token'],
            $validated['content_encoding'] ?? null,
        );

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:1024'],
        ]);

        $request->user()->deletePushSubscription($validated['endpoint']);

        return response()->json(['ok' => true]);
    }
}
