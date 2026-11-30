<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WahaService
{
    /**
     * Check if WAHA API credentials and session are configured.
     */
    public function isConfigured(): bool
    {
        $url = AppSetting::get('waha_api_url');
        $session = AppSetting::get('waha_session');

        return !empty($url) && !empty($session);
    }

    /**
     * Format phone number to international Indonesian format (628xxx).
     */
    public function formatPhone(?string $phone): string
    {
        if (blank($phone)) {
            return '';
        }

        // Strip non-digits
        $cleaned = preg_replace('/\D/', '', (string) $phone);

        // Normalize Indonesian prefix
        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62' . substr($cleaned, 1);
        } elseif (str_starts_with($cleaned, '8')) {
            $cleaned = '62' . $cleaned;
        }

        return $cleaned;
    }

    /**
     * Format into WAHA WhatsApp Chat ID (e.g. 628123456789@c.us).
     */
    public function toChatId(?string $phone): string
    {
        $formatted = $this->formatPhone($phone);
        if (empty($formatted)) {
            return '';
        }

        return str_contains($formatted, '@c.us') ? $formatted : "{$formatted}@c.us";
    }

    /**
     * Generate direct wa.me WhatsApp URL for 1-click fallback dispatch.
     */
    public function generateWaMeLink(?string $phone, string $message): string
    {
        $formatted = $this->formatPhone($phone);
        if (empty($formatted)) {
            return '#';
        }

        $encodedText = rawurlencode($message);
        return "https://wa.me/{$formatted}?text={$encodedText}";
    }

    /**
     * Send text message via WAHA API endpoint.
     *
     * @return array{success: bool, message: string, mode: string, payload?: mixed}
     */
    public function sendText(string $phone, string $message): array
    {
        $chatId = $this->toChatId($phone);
        if (empty($chatId)) {
            return [
                'success' => false,
                'message' => 'Nomor WhatsApp tidak valid atau kosong.',
                'mode' => 'validation_error',
            ];
        }

        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Kredensial WAHA API belum dikonfigurasi di Pengaturan API. Gunakan tombol direct WhatsApp Web.',
                'mode' => 'not_configured',
            ];
        }

        $apiUrl = rtrim(AppSetting::get('waha_api_url'), '/');
        $session = AppSetting::get('waha_session') ?: 'default';
        $apiKey = AppSetting::get('waha_api_key');

        $endpoint = "{$apiUrl}/api/sendText";
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if (!empty($apiKey)) {
            $headers['X-Api-Key'] = $apiKey;
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->post($endpoint, [
                    'session' => $session,
                    'chatId' => $chatId,
                    'text' => $message,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'message' => 'Pesan WhatsApp berhasil dikirim melalui WAHA API.',
                    'mode' => 'api',
                    'payload' => $response->json(),
                ];
            }

            Log::warning('WAHA sendText failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'message' => 'Gagal mengirim pesan via WAHA: ' . ($response->json('message') ?? 'HTTP ' . $response->status()),
                'mode' => 'api_error',
            ];
        } catch (\Throwable $e) {
            Log::error('WAHA sendText exception', [
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Koneksi ke WAHA API terputus atau timeout: ' . $e->getMessage(),
                'mode' => 'exception',
            ];
        }
    }
}
