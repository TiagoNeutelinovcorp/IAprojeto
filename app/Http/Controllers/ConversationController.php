<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model' => ['nullable', 'string', 'max:255'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['nullable', 'integer', 'min:1', 'max:32000'],
        ]);

        $conversation = $request->user()->conversations()->create([
            'title' => 'Nova conversa',
            'model' => $validated['model'] ?? config('services.openrouter.default_model'),
            'temperature' => $validated['temperature'] ?? 0.7,
            'max_tokens' => $validated['max_tokens'] ?? 1024,
        ]);

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'model' => $conversation->model,
                'temperature' => $conversation->temperature,
                'max_tokens' => $conversation->max_tokens,
                'messages' => [],
                'updated_at' => $conversation->updated_at->toISOString(),
            ],
        ], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeConversation($request, $conversation);

        $conversation->load('messages');

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'title' => $conversation->title ?? 'Nova conversa',
                'model' => $conversation->model,
                'temperature' => $conversation->temperature,
                'max_tokens' => $conversation->max_tokens,
                'messages' => $conversation->messages->map(fn ($message) => [
                    'id' => $message->id,
                    'role' => $message->role,
                    'content' => $message->content,
                    'model' => $message->model,
                    'created_at' => $message->created_at->toISOString(),
                ]),
                'updated_at' => $conversation->updated_at->toISOString(),
            ],
        ]);
    }

    public function destroy(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeConversation($request, $conversation);

        $conversation->delete();

        return response()->json(['message' => 'Conversa eliminada.']);
    }

    private function authorizeConversation(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);
    }
}
