<?php

namespace App\Services\Llm;

use App\Contracts\LlmProviderDriver;
use App\Models\LlmConnection;
use App\Services\Llm\Drivers\AnthropicDriver;
use App\Services\Llm\Drivers\GeminiDriver;
use App\Services\Llm\Drivers\OpenAiCompatibleDriver;

class LlmManager
{
    /**
     * Return all configured provider definitions from config/llm.php.
     *
     * @return array<string, array<string, mixed>>
     */
    public function providers(): array
    {
        return config('llm.providers', []);
    }

    public function providerConfig(string $provider): array
    {
        $providers = $this->providers();
        if (! isset($providers[$provider])) {
            throw new LlmException("Provider AI '{$provider}' tidak terdaftar.");
        }

        return $providers[$provider];
    }

    public function driver(string $provider): LlmProviderDriver
    {
        $config = $this->providerConfig($provider);
        $driverName = (string) ($config['driver'] ?? '');

        return match ($driverName) {
            'gemini' => app(GeminiDriver::class),
            'openai_compatible' => app(OpenAiCompatibleDriver::class),
            'anthropic' => app(AnthropicDriver::class),
            default => throw new LlmException("Driver LLM '{$driverName}' tidak didukung."),
        };
    }

    public function activeConnection(): ?LlmConnection
    {
        return LlmConnection::active();
    }

    public function isConfigured(): bool
    {
        $connection = $this->activeConnection();

        return $connection !== null
            && filled($connection->api_key)
            && filled($connection->selected_model)
            && isset($this->providers()[$connection->provider]);
    }

    /**
     * Ping provider /models endpoint and return available models.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function ping(string $provider, string $apiKey): array
    {
        $cleanKey = trim($apiKey);
        if ($cleanKey === '') {
            $label = $this->providerConfig($provider)['label'] ?? ucfirst($provider);
            throw new LlmException("API Key {$label} belum diisi.");
        }

        $config = $this->providerConfig($provider);

        return $this->driver($provider)->listModels($cleanKey, $config);
    }

    /**
     * Verify that the selected model actually supports structured JSON text output
     * (name-agnostic guard against image/audio/video-only models).
     *
     * @throws LlmException
     */
    public function probeJsonCapability(string $provider, string $apiKey, string $model): void
    {
        $config = $this->providerConfig($provider);
        $label = (string) ($config['label'] ?? ucfirst($provider));

        try {
            $res = $this->driver($provider)->generateJson(
                trim($apiKey),
                trim($model),
                'Return strictly this JSON object: {"ok": true}',
                $config,
                0.0,
            );

            if (! is_array($res['parsed'] ?? null)) {
                throw new LlmException("Model '{$model}' ({$label}) tidak mendukung output JSON teks.");
            }
        } catch (LlmException $e) {
            throw new LlmException(
                "Model '{$model}' ({$label}) gagal verifikasi kapabilitas JSON teks (kemungkinan model non-teks/image-gen): {$e->getMessage()}",
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Execute a JSON generation prompt against the active LlmConnection.
     *
     * @return array{parsed: array<string, mixed>, raw: string, provider: string, provider_label: string, model: string}
     */
    public function generateJson(string $prompt, float $temperature = 0.2): array
    {
        $connection = $this->activeConnection();
        if (! $connection || blank($connection->api_key) || blank($connection->selected_model)) {
            throw new LlmException('Provider & model AI belum dipilih. Silakan atur, ping, dan pilih model di Pengaturan API.');
        }

        $provider = $connection->provider;
        $config = $this->providerConfig($provider);
        $result = $this->driver($provider)->generateJson(
            (string) $connection->api_key,
            (string) $connection->selected_model,
            $prompt,
            $config,
            $temperature,
        );

        return [
            'parsed' => $result['parsed'],
            'raw' => $result['raw'],
            'provider' => $provider,
            'provider_label' => (string) ($config['label'] ?? ucfirst($provider)),
            'model' => (string) $connection->selected_model,
        ];
    }
}
