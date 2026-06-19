<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenRouterService
{
    public function isConfigured(): bool
    {
        return ! empty($this->apiKey());
    }

    public function getModels(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        return Cache::remember('openrouter.models', now()->addHour(), function () {
            $response = $this->client()->get('/models');

            if (! $response->successful()) {
                throw new RuntimeException('Não foi possível carregar os modelos do OpenRouter.');
            }

            return collect($response->json('data', []))
                ->map(fn (array $model) => [
                    'id' => $model['id'],
                    'name' => $model['name'] ?? $model['id'],
                    'description' => $model['description'] ?? null,
                    'context_length' => $model['context_length'] ?? null,
                    'pricing' => [
                        'prompt' => $model['pricing']['prompt'] ?? null,
                        'completion' => $model['pricing']['completion'] ?? null,
                    ],
                ])
                ->sortBy('name')
                ->values()
                ->all();
        });
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function streamChat(
        array $messages,
        string $model,
        float $temperature,
        int $maxTokens,
        callable $onChunk,
    ): string {
        if (! $this->isConfigured()) {
            throw new RuntimeException('A chave de API do OpenRouter não está configurada.');
        }

        $response = $this->client()
            ->withOptions(['stream' => true])
            ->post('/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
                'stream' => true,
            ]);

        $this->ensureSuccessful($response);

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';
        $fullContent = '';

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            while (($newlinePos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newlinePos));
                $buffer = substr($buffer, $newlinePos + 1);

                if ($line === '' || ! str_starts_with($line, 'data: ')) {
                    continue;
                }

                $payload = substr($line, 6);

                if ($payload === '[DONE]') {
                    break 2;
                }

                $decoded = json_decode($payload, true);

                if (! is_array($decoded)) {
                    continue;
                }

                $delta = $decoded['choices'][0]['delta']['content'] ?? '';

                if ($delta !== '') {
                    $fullContent .= $delta;
                    $onChunk($delta);
                }
            }
        }

        return $fullContent;
    }

    private function apiKey(): ?string
    {
        $key = config('services.openrouter.key');

        return filled($key) ? $key : null;
    }

    private function client()
    {
        return Http::baseUrl(rtrim(config('services.openrouter.url'), '/'))
            ->withToken($this->apiKey())
            ->withHeaders([
                'HTTP-Referer' => config('app.url'),
                'X-Title' => config('app.name'),
            ])
            ->acceptJson()
            ->timeout(120);
    }

    private function ensureSuccessful(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $message = $response->json('error.message')
            ?? $response->json('message')
            ?? 'Erro ao comunicar com o OpenRouter.';

        throw new RuntimeException($message);
    }
}
