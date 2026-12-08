<?php

namespace App\Services\Llm;

use Illuminate\Http\Client\Response;
use RuntimeException;

class LlmException extends RuntimeException
{
    public static function fromHttpResponse(string $providerLabel, Response $response): self
    {
        $status = $response->status();
        $apiMessage = (string) (
            $response->json('error.message')
            ?? $response->json('message')
            ?? $response->json('error')
            ?? ''
        );

        $detail = match (true) {
            in_array($status, [401, 403], true) => 'API Key tidak valid atau tidak memiliki izin akses.',
            $status === 429 => 'Kuota atau batas rate limit API habis (HTTP 429).',
            $status === 404 => 'Model atau endpoint tidak ditemukan (HTTP 404).',
            $status >= 500 => "Server {$providerLabel} sedang mengalami gangguan (HTTP {$status}).",
            default => "HTTP {$status}",
        };

        $suffix = $apiMessage !== '' ? " ({$apiMessage})" : '';

        return new self("{$providerLabel}: {$detail}{$suffix}", $status);
    }
}
