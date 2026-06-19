<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\OpenRouterService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChatController extends Controller
{
    public function index(Request $request, OpenRouterService $openRouter): Response
    {
        $conversations = $request->user()
            ->conversations()
            ->withCount('messages')
            ->latest('updated_at')
            ->get()
            ->map(fn (Conversation $conversation) => [
                'id' => $conversation->id,
                'title' => $conversation->title ?? 'Nova conversa',
                'model' => $conversation->model,
                'messages_count' => $conversation->messages_count,
                'updated_at' => $conversation->updated_at->toISOString(),
            ]);

        $activeConversation = null;

        if ($request->filled('conversation')) {
            $conversation = $request->user()
                ->conversations()
                ->with('messages')
                ->find($request->integer('conversation'));

            if ($conversation) {
                $activeConversation = $this->formatConversation($conversation);
            }
        }

        $models = [];

        if ($openRouter->isConfigured()) {
            try {
                $models = $openRouter->getModels();
            } catch (\Throwable) {
                $models = [];
            }
        }

        return Inertia::render('Chat/Index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'models' => $models,
            'openRouterConfigured' => $openRouter->isConfigured(),
            'defaultModel' => config('services.openrouter.default_model'),
            'defaults' => [
                'temperature' => 0.7,
                'max_tokens' => 1024,
            ],
        ]);
    }

    public function models(OpenRouterService $openRouter)
    {
        if (! $openRouter->isConfigured()) {
            return response()->json([
                'message' => 'A chave de API do OpenRouter não está configurada.',
            ], 503);
        }

        try {
            return response()->json([
                'models' => $openRouter->getModels(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    private function formatConversation(Conversation $conversation): array
    {
        return [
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
        ];
    }
}
