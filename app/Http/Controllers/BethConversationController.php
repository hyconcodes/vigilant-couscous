<?php

namespace App\Http\Controllers;

use App\Models\BethConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class BethConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = BethConversation::query()
            ->where('user_id', $user->id)
            ->withCount('messages')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id');

        if ($request->filled('step_id')) {
            $query->where('step_id', $request->integer('step_id'));
        }

        if ($request->filled('build_id')) {
            $query->where('build_id', $request->integer('build_id'));
        }

        $conversations = $query->limit(50)->get();

        return response()->json([
            'conversations' => $conversations->map(fn (BethConversation $conversation): array => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'build_id' => $conversation->build_id,
                'step_id' => $conversation->step_id,
                'build_title' => $conversation->build_title,
                'step_title' => $conversation->step_title,
                'messages_count' => $conversation->messages_count,
                'last_message_at' => $conversation->last_message_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function show(Request $request, BethConversation $conversation): JsonResponse
    {
        Gate::authorize('view', $conversation);

        $conversation->load(['messages' => fn ($query) => $query->orderBy('id')]);

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'build_id' => $conversation->build_id,
                'step_id' => $conversation->step_id,
                'build_title' => $conversation->build_title,
                'step_title' => $conversation->step_title,
                'last_message_at' => $conversation->last_message_at?->toIso8601String(),
            ],
            'messages' => $conversation->messages->map(fn ($message): array => [
                'id' => $message->id,
                'role' => $message->role,
                'content' => $message->content,
                'action' => $message->action,
                'selection' => $message->selection,
                'created_at' => $message->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}
