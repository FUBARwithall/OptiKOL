<?php

namespace App\Livewire\Settings;

use App\Models\AppSetting;
use App\Models\LlmConnection;
use App\Services\Llm\LlmManager;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Component;
use Mary\Traits\Toast;

class Index extends Component
{
    use Toast;

    /** @var array<string, string> */
    protected const APIFY_ACTORS = [
        'clockworks~tiktok-scraper' => 'TikTok Scraper',
        'apify~instagram-scraper' => 'Instagram Konten',
        'apify~instagram-profile-scraper' => 'Instagram Profil',
        'streamers~youtube-scraper' => 'YouTube Scraper',
    ];

    public string $apifyToken = '';

    // Multi-provider LLM Switcher state
    public string $llmProvider = 'gemini';
    /** @var array<string, string> */
    public array $llmKeys = [];
    /** @var array<string, string> */
    public array $llmModels = [];
    /** @var array<string, array<int, array{id: string, name: string}>> */
    public array $llmAvailableModels = [];
    /** @var array<string, ?string> */
    public array $llmLastPingedAt = [];
    public ?string $activeLlmProvider = null;

    // Show/hide secrets
    public bool $showApify = false;
    public bool $showLlmKey = false;

    // Status ping
    public ?string $apifyStatus = null;
    public ?string $llmStatus = null;
    /** @var array<string, mixed>|null */
    public ?array $apifyAccount = null;
    /** @var array<int, array<string, mixed>> */
    public array $apifyActorsHealth = [];

    protected function ensureAdmin(): void
    {
        abort_unless(Auth::user()?->role === 'admin' && Auth::user()?->isApproved(), 403);
    }

    public function mount(): void
    {
        $this->ensureAdmin();

        // Load murni dari database
        $this->apifyToken = AppSetting::get('apify_api_token') ?? '';

        if ($this->apifyToken !== '') {
            $cached = AppSetting::get('apify_account_info');
            if (is_string($cached) && $cached !== '') {
                $decoded = json_decode($cached, true);
                if (is_array($decoded)) {
                    $this->apifyAccount = $decoded;
                }
            }

            $cachedHealth = AppSetting::get('apify_actors_health');
            if (is_string($cachedHealth) && $cachedHealth !== '') {
                $decodedHealth = json_decode($cachedHealth, true);
                if (is_array($decodedHealth)) {
                    $this->apifyActorsHealth = $decodedHealth;
                }
            }
        }

        $providers = array_keys(app(LlmManager::class)->providers());
        $connections = LlmConnection::all()->keyBy('provider');

        foreach ($providers as $key) {
            $conn = $connections->get($key);
            $this->llmKeys[$key] = (string) ($conn?->api_key ?? '');
            $this->llmModels[$key] = (string) ($conn?->selected_model ?? '');
            $this->llmAvailableModels[$key] = is_array($conn?->available_models) ? $conn->available_models : [];
            $this->llmLastPingedAt[$key] = $conn?->last_pinged_at?->diffForHumans();
        }

        $active = $connections->firstWhere('is_active', true);
        $this->activeLlmProvider = $active?->provider;
        $this->llmProvider = $active?->provider ?? ($providers[0] ?? 'gemini');
    }

    public function switchLlmProvider(string $provider): void
    {
        $providers = app(LlmManager::class)->providers();
        if (! isset($providers[$provider])) {
            return;
        }

        $this->llmProvider = $provider;
        $this->llmStatus = null;
        $this->showLlmKey = false;
    }

    public function pingLlmConnection(): void
    {
        $this->ensureAdmin();

        $key = trim((string) ($this->llmKeys[$this->llmProvider] ?? ''));
        $llm = app(LlmManager::class);
        $label = $llm->providerConfig($this->llmProvider)['label'] ?? ucfirst($this->llmProvider);

        if ($key === '') {
            $this->llmStatus = "Gagal: API Key {$label} belum diisi.";
            $this->error("API Key {$label} belum diisi.");
            return;
        }

        try {
            $models = $llm->ping($this->llmProvider, $key);
            $this->llmAvailableModels[$this->llmProvider] = $models;

            $currentModel = (string) ($this->llmModels[$this->llmProvider] ?? '');
            $modelIds = array_column($models, 'id');
            if ($currentModel !== '' && ! in_array($currentModel, $modelIds, true)) {
                $this->llmModels[$this->llmProvider] = '';
            }

            $conn = LlmConnection::updateOrCreate(
                ['provider' => $this->llmProvider],
                [
                    'api_key' => $key,
                    'available_models' => $models,
                    'selected_model' => $this->llmModels[$this->llmProvider] !== '' ? $this->llmModels[$this->llmProvider] : null,
                    'last_pinged_at' => now(),
                ]
            );

            $this->llmLastPingedAt[$this->llmProvider] = $conn->last_pinged_at?->diffForHumans();
            $count = count($models);
            $this->llmStatus = "Terkoneksi: {$count} model {$label} tersedia.";
            $this->success("Ping {$label} berhasil! {$count} model tersedia untuk dipilih.");
        } catch (\Throwable $e) {
            $this->llmStatus = 'Gagal: ' . $e->getMessage();
            $this->error($e->getMessage());
        }
    }

    public function saveSettings(): void
    {
        $this->ensureAdmin();

        $llm = app(LlmManager::class);
        $providers = array_keys($llm->providers());
        $selectedProvider = in_array($this->llmProvider, $providers, true) ? $this->llmProvider : ($providers[0] ?? 'gemini');
        $selectedKey = trim((string) ($this->llmKeys[$selectedProvider] ?? ''));
        $selectedModel = trim((string) ($this->llmModels[$selectedProvider] ?? ''));

        if ($selectedKey !== '' && $selectedModel === '') {
            $label = $llm->providerConfig($selectedProvider)['label'] ?? ucfirst($selectedProvider);
            $this->addError('llmModel', "Silakan ping {$label} dan pilih salah satu model terlebih dahulu.");
            $this->error("Pilih model untuk {$label} sebelum menyimpan (klik Ping & Muat Model terlebih dahulu).");
            return;
        }

        if ($selectedKey !== '' && $selectedModel !== '') {
            $existingActive = LlmConnection::active();
            $unchanged = $existingActive
                && $existingActive->provider === $selectedProvider
                && (string) $existingActive->api_key === $selectedKey
                && (string) $existingActive->selected_model === $selectedModel;

            if (! $unchanged) {
                try {
                    $llm->probeJsonCapability($selectedProvider, $selectedKey, $selectedModel);
                } catch (\Throwable $e) {
                    $this->llmStatus = 'Gagal: ' . $e->getMessage();
                    $this->addError('llmModel', $e->getMessage());
                    $this->error($e->getMessage());
                    return;
                }
            }
        }

        $previousApifyToken = AppSetting::get('apify_api_token') ?? '';
        $trimmedApifyToken = trim($this->apifyToken);

        DB::transaction(function () use ($providers, $selectedProvider, $previousApifyToken, $trimmedApifyToken) {
            AppSetting::set('apify_api_token', $trimmedApifyToken, true, 'Token API Apify Scraper');

            if ($trimmedApifyToken === '' || $trimmedApifyToken !== $previousApifyToken) {
                AppSetting::set('apify_account_info', '', false, 'Snapshot Info Akun Apify');
                AppSetting::set('apify_actors_health', '', false, 'Snapshot Health Actors Apify');
                $this->apifyAccount = null;
                $this->apifyActorsHealth = [];
            }

            foreach ($providers as $provider) {
                $apiKey = trim((string) ($this->llmKeys[$provider] ?? ''));
                $model = trim((string) ($this->llmModels[$provider] ?? ''));
                $available = $this->llmAvailableModels[$provider] ?? [];
                $isActive = ($provider === $selectedProvider) && $apiKey !== '' && $model !== '';

                LlmConnection::updateOrCreate(
                    ['provider' => $provider],
                    [
                        'api_key' => $apiKey !== '' ? $apiKey : null,
                        'selected_model' => $model !== '' ? $model : null,
                        'available_models' => ! empty($available) ? $available : null,
                        'is_active' => $isActive,
                    ]
                );
            }
        });

        $active = LlmConnection::active();
        $this->activeLlmProvider = $active?->provider;

        $this->success('Kredensial dan pengaturan AI berhasil disimpan ke database (terenkripsi).');
    }

    public function testApifyConnection(): void
    {
        $this->ensureAdmin();

        $token = trim($this->apifyToken);

        if (empty($token)) {
            $this->apifyAccount = null;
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
                $planName = $user['plan']['description'] ?? $user['plan']['id'] ?? null;
                $maxMonthlyUsd = isset($user['plan']['maxMonthlyUsageUsd'])
                    ? (float) $user['plan']['maxMonthlyUsageUsd']
                    : null;

                $monthlyUsageUsd = null;
                $cycleEndAt = null;
                $activeJobs = null;
                $maxJobs = null;

                try {
                    $limitsResp = Http::withToken($token)
                        ->timeout(10)
                        ->get('https://api.apify.com/v2/users/me/limits');

                    if ($limitsResp->successful()) {
                        $limits = $limitsResp->json('data') ?? $limitsResp->json();
                        if (isset($limits['current']['monthlyUsageUsd'])) {
                            $monthlyUsageUsd = (float) $limits['current']['monthlyUsageUsd'];
                        }
                        if (isset($limits['limits']['maxMonthlyUsageUsd'])) {
                            $maxMonthlyUsd = (float) $limits['limits']['maxMonthlyUsageUsd'];
                        }
                        if (isset($limits['current']['activeActorJobCount'])) {
                            $activeJobs = (int) $limits['current']['activeActorJobCount'];
                        }
                        if (isset($limits['limits']['maxConcurrentActorJobs'])) {
                            $maxJobs = (int) $limits['limits']['maxConcurrentActorJobs'];
                        }
                        $cycleEndAt = $limits['monthlyUsageCycle']['endAt'] ?? null;
                    }
                } catch (\Throwable) {
                    // Limits endpoint is optional; keep base account info
                }

                $this->apifyAccount = [
                    'username' => $username,
                    'email' => $user['email'] ?? null,
                    'plan' => $planName,
                    'monthly_usage_usd' => $monthlyUsageUsd,
                    'max_monthly_usage_usd' => $maxMonthlyUsd,
                    'active_jobs' => $activeJobs,
                    'max_jobs' => $maxJobs,
                    'cycle_end_at' => $cycleEndAt,
                    'checked_at' => now()->toIso8601String(),
                ];

                AppSetting::set('apify_account_info', json_encode($this->apifyAccount), false, 'Snapshot Info Akun Apify');

                $this->apifyStatus = "Terkoneksi: @{$username}";
                $this->runApifyActorsHealthCheck($token);
                $this->success("Koneksi Apify Berhasil: @{$username}");
            } else {
                $this->apifyAccount = null;
                $this->apifyActorsHealth = [];
                AppSetting::set('apify_account_info', '', false, 'Snapshot Info Akun Apify');
                AppSetting::set('apify_actors_health', '', false, 'Snapshot Health Actors Apify');
                $this->apifyStatus = "Gagal (HTTP {$response->status()})";
                $this->error("Koneksi Apify Gagal: Token tidak valid.");
            }
        } catch (\Throwable $e) {
            $this->apifyStatus = "Error: " . $e->getMessage();
            $this->error("Koneksi gagal: " . $e->getMessage());
        }
    }

    public function checkApifyActorsHealth(): void
    {
        $this->ensureAdmin();

        $token = trim($this->apifyToken);
        if ($token === '') {
            $this->error('Token Apify belum diisi.');
            return;
        }

        $this->runApifyActorsHealthCheck($token);

        $healthyCount = collect($this->apifyActorsHealth)->where('status', 'healthy')->count();
        $totalCount = count($this->apifyActorsHealth);

        if ($healthyCount === $totalCount) {
            $this->success("Semua {$totalCount} Apify Actor dalam kondisi sehat.");
        } else {
            $this->warning("{$healthyCount}/{$totalCount} Apify Actor sehat. Periksa actor yang bermasalah.");
        }
    }

    protected function runApifyActorsHealthCheck(string $token): void
    {
        $actorIds = array_keys(self::APIFY_ACTORS);

        $responses = Http::pool(function (Pool $pool) use ($actorIds, $token) {
            foreach ($actorIds as $actorId) {
                $pool->as($actorId)
                    ->withToken($token)
                    ->timeout(10)
                    ->get("https://api.apify.com/v2/acts/{$actorId}");
            }
        });

        $results = [];

        foreach (self::APIFY_ACTORS as $actorId => $label) {
            $resp = $responses[$actorId] ?? null;

            if (! $resp instanceof Response) {
                $results[] = [
                    'actor_id' => $actorId,
                    'label' => $label,
                    'status' => 'error',
                    'status_label' => 'Timeout / Offline',
                    'success_rate' => null,
                    'is_deprecated' => false,
                    'detail' => 'Tidak dapat menjangkau endpoint Apify',
                ];
                continue;
            }

            if (! $resp->successful()) {
                $httpStatus = $resp->status();
                $detail = match ($httpStatus) {
                    401 => 'Token tidak valid',
                    402, 403 => 'Akses terbatas / butuh rental',
                    404 => 'Actor tidak ditemukan',
                    default => "HTTP {$httpStatus}",
                };

                $results[] = [
                    'actor_id' => $actorId,
                    'label' => $label,
                    'status' => 'error',
                    'status_label' => "HTTP {$httpStatus}",
                    'success_rate' => null,
                    'is_deprecated' => false,
                    'detail' => $detail,
                ];
                continue;
            }

            $data = $resp->json('data') ?? $resp->json();
            $isDeprecated = (bool) ($data['isDeprecated'] ?? false);
            $runStats = $data['stats']['publicActorRunStats30Days'] ?? [];
            $totalRuns = (int) ($runStats['TOTAL'] ?? 0);
            $succeededRuns = (int) ($runStats['SUCCEEDED'] ?? 0);
            $successRate = $totalRuns > 0 ? round(($succeededRuns / $totalRuns) * 100, 1) : null;

            $status = 'healthy';
            $statusLabel = 'Sehat';
            $detail = $successRate !== null ? "Success rate 30h: {$successRate}%" : 'Tersedia & siap dijalankan';

            if ($isDeprecated) {
                $status = 'degraded';
                $statusLabel = 'Deprecated';
                $detail = 'Actor ditandai deprecated oleh Apify';
            } elseif ($successRate !== null && $successRate < 80.0) {
                $status = 'degraded';
                $statusLabel = 'Menurun';
                $detail = "Success rate 30h rendah ({$successRate}%)";
            }

            $results[] = [
                'actor_id' => $actorId,
                'label' => $label,
                'status' => $status,
                'status_label' => $statusLabel,
                'success_rate' => $successRate,
                'is_deprecated' => $isDeprecated,
                'detail' => $detail,
            ];
        }

        $this->apifyActorsHealth = $results;
        AppSetting::set('apify_actors_health', json_encode($results), false, 'Snapshot Health Actors Apify');
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'llmProviders' => app(LlmManager::class)->providers(),
        ])->layout('layouts.app');
    }
}
