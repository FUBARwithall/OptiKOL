<?php

namespace App\Services\Llm\Drivers;

use App\Contracts\LlmProviderDriver;
use App\Services\Llm\Drivers\Concerns\ParsesJsonResponse;
use App\Services\Llm\LlmException;
use Illuminate\Support\Facades\Http;

class AnthropicDriver implements LlmProviderDriver
{
    use ParsesJsonResponse;

    public function listModels(string $apiKey, array $config): array
    {
        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.anthropic.com/v1'), '/');
        $version = (string) ($config['anthropic_version'] ?? '2023-06-01');
        $label = (string) ($config['label'] ?? 'Anthropic Claude');
        $timeout = (int) config('llm.timeout_seconds', 25);

        $response = Http::timeout($timeout)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => $version,
            ])
            ->get("{$baseUrl}/models");

        if (! $response->successful()) {
            throw LlmException::fromHttpResponse($label, $response);
        }

        $models = collect($response->json('data', []))
            ->map(function (array $model): array {
                $id = (string) ($model['id'] ?? '');
                $display = trim((string) ($model['display_name'] ?? $id));

                return [
                    'id' => $id,
                    'name' => $display !== '' && $display !== $id ? "{$display} ({$id})" : $id,
                ];
            })
            ->filter(fn (array $m) => $m['id'] !== '')
            ->values()
            ->all();

        if (empty($models)) {
            throw new LlmException("{$label}: Tidak ada model Claude yang tersedia untuk API key ini.");
        }

        return $models;
    }

    public function generateJson(string $apiKey, string $model, string $prompt, array $config, float $temperature = 0.2): array
    {
        $baseUrl = rtrim((string) ($config['base_url'] ?? 'https://api.anthropic.com/v1'), '/');
        $version = (string) ($config['anthropic_version'] ?? '2023-06-01');
        $label = (string) ($config['label'] ?? 'Anthropic Claude');
        $timeout = (int) config('llm.timeout_seconds', 25);

        $response = Http::timeout($timeout)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => $version,
                'Content-Type' => 'application/json',
            ])
            ->post("{$baseUrl}/messages", [
                'model' => $model,
                'max_tokens' => 2048,
                'temperature' => $temperature,
                'system' => 'Respond strictly with a single valid JSON object matching the requested schema. Do not include markdown fences or extra commentary.',
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw LlmException::fromHttpResponse($label, $response);
        }

        $rawText = (string) ($response->json('content.0.text') ?? '');

        return $this->decodeJsonPayload($label, $rawText);
    }
}
