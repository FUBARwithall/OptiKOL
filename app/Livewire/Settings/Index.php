<?php

namespace App\Livewire\Settings;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use Mary\Traits\Toast;

class Index extends Component
{
    use Toast;

    public string $apifyToken = '';
    public string $geminiApiKey = '';
    public string $wahaApiUrl = '';
    public string $wahaSession = '';

    // Show/hide secrets
    public bool $showApify = false;
    public bool $showGemini = false;

    // Status ping
    public ?string $apifyStatus = null;
    public ?string $wahaStatus = null;
    public ?string $geminiStatus = null;

    public function mount(): void
    {
        // Load murni dari database
        $this->apifyToken = AppSetting::get('apify_api_token') ?? '';
        $this->geminiApiKey = AppSetting::get('gemini_api_key') ?? '';
        $this->wahaApiUrl = AppSetting::get('waha_api_url') ?? 'http://localhost:3000';
        $this->wahaSession = AppSetting::get('waha_session') ?? 'default';
    }

    public function saveSettings(): void
    {
        $this->validate([
            'wahaApiUrl' => 'nullable|url',
            'wahaSession' => 'nullable|string|max:50',
        ]);

        AppSetting::set('apify_api_token', trim($this->apifyToken), true, 'Token API Apify Scraper');
        AppSetting::set('gemini_api_key', trim($this->geminiApiKey), true, 'Google Gemini API Key untuk Audit LLM');
        AppSetting::set('waha_api_url', trim($this->wahaApiUrl), false, 'URL Endpoint WhatsApp HTTP API (WAHA)');
        AppSetting::set('waha_session', trim($this->wahaSession), false, 'Session Name WAHA WhatsApp');

        $this->success('Kredensial dan pengaturan berhasil disimpan ke database (terenkripsi).');
    }

    public function testApifyConnection(): void
    {
        $token = trim($this->apifyToken);

        if (empty($token)) {
            $this->error('Token Apify belum diisi.');
            return;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->get('https://api.apify.com/v2/users/me');

            if ($response->successful()) {
                $user = $response->json('data') ?? $response->json();
                $username = $user['username'] ?? 'Akun Terverifikasi';
                $this->apifyStatus = "Terkoneksi: @{$username}";
                $this->success("Koneksi Apify Berhasil: @{$username}");
            } else {
                $this->apifyStatus = "Gagal (HTTP {$response->status()})";
                $this->error("Koneksi Apify Gagal: Token tidak valid.");
            }
        } catch (\Throwable $e) {
            $this->apifyStatus = "Error: " . $e->getMessage();
            $this->error("Koneksi gagal: " . $e->getMessage());
        }
    }

    public function testWahaConnection(): void
    {
        $url = rtrim(trim($this->wahaApiUrl), '/');

        if (empty($url)) {
            $this->error('URL WAHA belum diisi.');
            return;
        }

        try {
            $response = Http::timeout(5)->get("{$url}/api/sessions");

            if ($response->successful()) {
                $this->wahaStatus = "Terkoneksi ke server WAHA";
                $this->success("Koneksi WAHA Berhasil: Server aktif.");
            } else {
                $this->wahaStatus = "Server merespons status {$response->status()}";
                $this->warning("Server WAHA merespons HTTP {$response->status()}");
            }
        } catch (\Throwable $e) {
            $this->wahaStatus = "Server WAHA offline / tidak terjangkau";
            $this->error("Tidak dapat terhubung ke WAHA: Pastikan docker/service WAHA aktif.");
        }
    }

    public function render()
    {
        return view('livewire.settings.index')->layout('layouts.app');
    }
}
