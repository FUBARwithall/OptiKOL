<?php

namespace App\Services\Llm\Drivers;

use App\Contracts\LlmProviderDriver;
use App\Services\Llm\Drivers\Concerns\ParsesJsonResponse;
use App\Services\Llm\LlmException;
use Illuminate\Support\Facades\Http;

class OpenAiCompatibleDriver implements LlmProviderDriver
{
    use ParsesJsonResponse;

    /**
     * Model ID substrings that are non-chat / non-text-generation models.
     */
    private const EXCLUDED_SUBSTRINGS = [
        'embedding',
        'whisper',
        'tts',
        'dall-e',
        'moderation',
        'realtime',
        'audio',
        'transcribe',
        'image',
        'sora',
        'imagine',
    ];

    public function listModels(string $apiKey, array $config): array
    {
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $label = (string) ($config['label'] ?? 'OpenAI Compatible');
        $timeout = (int) config('llm.timeout_seconds', 25);

        $response = Http::timeout($timeout)
            ->withToken($apiKey)
            ->get("{$baseUrl}/models");

        if (! $response->successful()) {
            throw LlmException::fromHttpResponse($label, $response);
        }

        $models = collect($response->json('data', []))
            ->filter(function (array $model): bool {
                $id = mb_strtolower((string) ($model['id'] ?? ''));
                if ($id === '') {
                    return false;
                }

                foreach (self::EXCLUDED_SUBSTRINGS as $needle) {
                    if (str_contains($id, $needle)) {
                        return false;
                    }
                }

                return true;
            })
            ->map(fn (array $model): array => [
                'id' => (string) $model['id'],
                'name' => (string) $model['id'],
            ])
            ->sortBy('id')
            ->values()
            ->all();

        if (empty($models)) {
            throw new LlmException("{$label}: Tidak ada model chat yang tersedia untuk API key ini.");
        }

        return $models;
    }

    public function generateJson(string $apiKey, string $model, string $prompt, array $config, float $temperature = 0.2): array
    {
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $label = (string) ($config['label'] ?? 'OpenAI Compatible');
        $timeout = (int) config('llm.timeout_seconds', 25);

        $response = Http::timeout($timeout)
            ->withToken($apiKey)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'temperature' => $temperature,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You are a helpful assistant that always responds with a valid JSON object matching the requested schema.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw LlmException::fromHttpResponse($label, $response);
        }

        $rawText = (string) ($response->json('choices.0.message.content') ?? '');

        return $this->decodeJsonPayload($label, $rawText);
    }
}
