<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\OpenRouterService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatMessageController extends Controller
{
    public function store(Request $request, Conversation $conversation, OpenRouterService $openRouter): StreamedResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 403);

        if (! $openRouter->isConfigured()) {
            abort(503, 'A chave de API do OpenRouter não está configurada.');
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:50000'],
            'model' => ['required', 'string', 'max:255'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['required', 'integer', 'min:1', 'max:32000'],
        ]);

        $conversation->update([
            'model' => $validated['model'],
            'temperature' => $validated['temperature'],
            'max_tokens' => $validated['max_tokens'],
        ]);

        $userMessage = $conversation->messages()->create([
            'role' => 'user',
            'content' => $validated['content'],
        ]);

        if ($conversation->messages()->where('role', 'user')->count() === 1) {
            $conversation->update([
                'title' => $this->generateTitle($validated['content']),
            ]);
        }

        $history = $conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn (Message $message) => [
                'role' => $message->role,
                'content' => $message->content,
            ])
            ->all();

        return response()->stream(function () use (
            $openRouter,
            $history,
            $validated,
            $conversation,
            $userMessage,
        ) {
            $this->sendEvent('start', [
                'user_message' => [
                    'id' => $userMessage->id,
                    'role' => $userMessage->role,
                    'content' => $userMessage->content,
                    'created_at' => $userMessage->created_at->toISOString(),
                ],
                'conversation' => [
                    'id' => $conversation->id,
                    'title' => $conversation->title,
                    'model' => $conversation->model,
                    'temperature' => $conversation->temperature,
                    'max_tokens' => $conversation->max_tokens,
                ],
            ]);

            try {
                $assistantContent = $openRouter->streamChat(
                    $history,
                    $validated['model'],
                    (float) $validated['temperature'],
                    (int) $validated['max_tokens'],
                    fn (string $chunk) => $this->sendEvent('chunk', ['content' => $chunk]),
                );

                $assistantMessage = $conversation->messages()->create([
                    'role' => 'assistant',
                    'content' => $assistantContent,
                    'model' => $validated['model'],
                ]);

                $conversation->touch();

                $this->sendEvent('done', [
                    'assistant_message' => [
                        'id' => $assistantMessage->id,
                        'role' => $assistantMessage->role,
                        'content' => $assistantMessage->content,
                        'model' => $assistantMessage->model,
                        'created_at' => $assistantMessage->created_at->toISOString(),
                    ],
                ]);
            } catch (\Throwable $e) {
                $this->sendEvent('error', [
                    'message' => $e->getMessage(),
                ]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function generateTitle(string $content): string
    {
        $title = trim(preg_replace('/\s+/', ' ', $content) ?? $content);

        if (mb_strlen($title) <= 50) {
            return $title;
        }

        return mb_substr($title, 0, 47).'...';
    }

    private function sendEvent(string $type, array $data = []): void
    {
        echo 'data: '.json_encode(['type' => $type, ...$data])."\n\n";

        if (ob_get_level() > 0) {
            ob_flush();
        }

        flush();
    }
}
