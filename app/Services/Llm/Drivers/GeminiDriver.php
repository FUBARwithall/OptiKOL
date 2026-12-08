<?php

namespace App\Services\Llm\Drivers;

use App\Contracts\LlmProviderDriver;
use App\Services\Llm\Drivers\Concerns\ParsesJsonResponse;
use App\Services\Llm\LlmException;
use Illuminate\Support\Facades\Http;

class GeminiDriver implements LlmProviderDriver
{
    use ParsesJsonResponse;

    private const EXCLUDED_NAME_SUBSTRINGS = [
        'embedding',
        'aqa',
        'image',
        'imagen',
        'nano-banana',
        'banana',
        'veo',
        'lyria',
        'tts',
        'audio',
        'robotics',
        'computer-use',
        'bisection',
        'deep-research',
    ];

    private const EXCLUDED_DESC_SUBSTRINGS = [
        'image generation',
        'generate images',
        'text-to-image',
        'text-to-speech',
        'video generation',
        'audio generation',
        'music generation',
    ];

    public function listModels(string $apiKey, array $config): array
    {
        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $label = (string) ($config['label'] ?? 'Google Gemini');
        $timeout = (int) config('llm.timeout_seconds', 25);

        $response = Http::timeout($timeout)
            ->get("{$baseUrl}/models", ['key' => $apiKey]);

        if (! $response->successful()) {
            throw LlmException::fromHttpResponse($label, $response);
        }

        $models = collect($response->json('models', []))
            ->filter(function (array $model): bool {
                $methods = $model['supportedGenerationMethods'] ?? [];
                if (! in_array('generateContent', $methods, true)) {
                    return false;
                }

                $haystackName = mb_strtolower((string) ($model['name'] ?? '') . ' ' . ($model['displayName'] ?? ''));
                foreach (self::EXCLUDED_NAME_SUBSTRINGS as $needle) {
                    if (str_contains($haystackName, $needle)) {
                        return false;
                    }
                }

                $desc = mb_strtolower((string) ($model['description'] ?? ''));
                foreach (self::EXCLUDED_DESC_SUBSTRINGS as $needle) {
                    if (str_contains($desc, $needle)) {
                        return false;
                    }
                }

                return true;
            })
            ->map(function (array $model): array {
                $id = preg_replace('/^models\//', '', (string) ($model['name'] ?? ''));
                $display = trim((string) ($model['displayName'] ?? $id));

                return [
                    'id' => $id,
                    'name' => $display !== '' ? "{$display} ({$id})" : $id,
                ];
            })
            ->filter(fn (array $m) => $m['id'] !== '')
            ->values()
            ->all();

        if (empty($models)) {
            throw new LlmException("{$label}: Tidak ada model generateContent yang tersedia untuk API key ini.");
        }

        return $models;
    }

    public function generateJson(string $apiKey, string $model, string $prompt, array $config, float $temperature = 0.2): array
    {
        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $label = (string) ($config['label'] ?? 'Google Gemini');
        $timeout = (int) config('llm.timeout_seconds', 25);

        $response = Http::timeout($timeout)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post("{$baseUrl}/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => $temperature,
                ],
            ]);

        if (! $response->successful()) {
            throw LlmException::fromHttpResponse($label, $response);
        }

        $rawText = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');

        return $this->decodeJsonPayload($label, $rawText);
    }
}
