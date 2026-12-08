<?php

namespace App\Contracts;

use App\Services\Llm\LlmException;

interface LlmProviderDriver
{
    /**
     * Validate the API key by listing available text-generation models.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, array{id: string, name: string}>
     *
     * @throws LlmException
     */
    public function listModels(string $apiKey, array $config): array;

    /**
     * Send a structured JSON prompt and return decoded JSON plus raw text.
     *
     * @param  array<string, mixed>  $config
     * @return array{parsed: array<string, mixed>, raw: string}
     *
     * @throws LlmException
     */
    public function generateJson(string $apiKey, string $model, string $prompt, array $config, float $temperature = 0.2): array;
}
