<?php

namespace App\Services\Llm\Drivers\Concerns;

use App\Services\Llm\LlmException;

trait ParsesJsonResponse
{
    /**
     * Decode a JSON string, stripping optional markdown code fences if present.
     *
     * @return array{parsed: array<string, mixed>, raw: string}
     */
    protected function decodeJsonPayload(string $providerLabel, string $rawText): array
    {
        $trimmed = trim($rawText);

        if ($trimmed === '') {
            throw new LlmException("Respons {$providerLabel} kosong.");
        }

        $candidate = $trimmed;
        if (preg_match('/^```(?:json)?\s*\R(.*?)\R```$/is', $trimmed, $matches)) {
            $candidate = trim($matches[1]);
        }

        $parsed = json_decode($candidate, true);

        if (! is_array($parsed)) {
            throw new LlmException("Respons {$providerLabel} tidak sesuai format JSON yang diharapkan.");
        }

        return [
            'parsed' => $parsed,
            'raw' => $candidate,
        ];
    }
}
