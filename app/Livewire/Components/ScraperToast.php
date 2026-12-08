<?php

namespace App\Livewire\Components;

use App\Models\Content;
use App\Models\Kol;
use App\Models\ScrapeRun;
use App\Services\Scraper\ProfileScraperService;
use App\Services\Scraper\ScrapeDispatcher;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ScraperToast extends Component
{
    #[Locked]
    public ?array $job = null;

    #[Locked]
    public int $elapsed = 0;

    /** @var array<int, string> */
    #[Locked]
    public array $runIds = [];

    #[Locked]
    public ?string $contentId = null;

    protected $listeners = [
        'start-scraping' => 'startJob',
        'scraper-started' => 'attachRuns',
        'content-scrape-started' => 'attachContent',
        'cancel-scraping' => 'cancelJob',
    ];

    public function mount(): void
    {
        if (! $this->canManageScraping()) {
            return;
        }

        $this->runIds = ScrapeRun::query()
            ->where('requested_by', Auth::id())
            ->active()
            ->latest()
            ->pluck('id')
            ->all();

        if ($this->runIds !== []) {
            $this->hydrateJobFromRuns();
            return;
        }
    }

    protected function canManageScraping(): bool
    {
        $user = Auth::user();

        return $user !== null
            && in_array($user->role, ['admin', 'kol_specialist'], true)
            && $user->approval_status === 'approved';
    }

    protected function ensureCanManageScraping(): void
    {
        abort_unless($this->canManageScraping(), 403);
    }

    /**
     * Backwards-compatible entry point for components that still fire
     * the start-scraping event. New code should use ScrapeDispatcher.
     */
    public function startJob(string $kolId, ?string $socialId = null): void
    {
        $this->ensureCanManageScraping();

        $kol = Kol::with('socials')->find($kolId);

        if (! $kol) {
            return;
        }

        $runs = app(ScrapeDispatcher::class)->dispatchForKol($kol, Auth::id(), $socialId);

        if ($runs->isEmpty()) {
            return;
        }

        $this->attachRuns($runs->pluck('id')->all());
    }

    /**
     * @param  array<int, string>  $runIds
     */
    public function attachRuns(array $runIds): void
    {
        $this->ensureCanManageScraping();

        $user = Auth::user();
        $this->contentId = null;
        $this->runIds = ScrapeRun::query()
            ->whereIn('id', $runIds)
            ->when($user?->role !== 'admin', fn ($q) => $q->where('requested_by', Auth::id()))
            ->pluck('id')
            ->all();

        $this->hydrateJobFromRuns();
    }

    public function attachContent(string $contentId): void
    {
        $this->ensureCanManageScraping();

        $this->runIds = [];
        $this->contentId = $contentId;
        $this->hydrateJobFromContent();
    }

    public function pollProgress(): void
    {
        if (! $this->canManageScraping() || ($this->job['status'] ?? null) !== 'running') {
            return;
        }

        if ($this->contentId) {
            $this->hydrateJobFromContent();

            if (($this->job['status'] ?? null) === 'running') {
                return;
            }

            $this->dispatch('content-scraped', contentId: $this->contentId);
            $this->dispatch('scraper-status-updated');
            return;
        }

        $this->hydrateJobFromRuns();

        if (($this->job['status'] ?? null) === 'running') {
            return;
        }

        $kolId = $this->job['kol_id'] ?? null;

        if ($kolId) {
            $this->dispatch('kol-scraped', kolId: $kolId);
        }

        $this->dispatch('scraper-status-updated');
    }

    public function cancelJob(): void
    {
        $this->ensureCanManageScraping();

        if ($this->contentId) {
            $content = Content::with('campaignKol.kol')->find($this->contentId);
            if ($content && $content->scrape_status === 'in_progress') {
                $content->update(['scrape_status' => 'failed']);
            }

            $this->job = [
                'status' => 'cancelled',
                'is_content' => true,
                'kol_name' => $content?->campaignKol?->kol?->name ?? 'Konten H+7',
                'platform' => $content?->platform,
                'total' => 1,
                'completed' => 0,
                'failed' => 0,
                'failed_social_ids' => [],
                'message' => 'Scraping H+7 dibatalkan.',
                'started_at' => time(),
            ];
            $this->contentId = null;
            $this->dispatch('scraper-status-updated');
            return;
        }

        $runs = ScrapeRun::with('social')
            ->whereIn('id', $this->runIds)
            ->where('requested_by', Auth::id())
            ->active()
            ->get();

        if ($runs->isEmpty()) {
            $this->dismiss();

            return;
        }

        $scraper = app(ProfileScraperService::class);
        $kolId = null;

        foreach ($runs as $run) {
            if ($run->actor_id && $run->apify_run_id) {
                $scraper->abortActorRun($run->actor_id, $run->apify_run_id);
            }

            $run->update([
                'status' => ScrapeRun::STATUS_ABORTED,
                'error' => 'Dibatalkan oleh pengguna.',
                'finished_at' => now(),
            ]);

            $kolId ??= $run->social?->kol_id;
        }

        $this->job = [
            'status' => 'cancelled',
            'kol_id' => $kolId,
            'kol_name' => $runs->first()->social?->kol?->name ?? 'KOL',
            'total' => $runs->count(),
            'completed' => 0,
            'failed' => 0,
            'failed_social_ids' => [],
            'message' => 'Scraping dibatalkan oleh pengguna.',
            'started_at' => time(),
        ];
        $this->runIds = [];

        if ($kolId) {
            $this->dispatch('kol-scraped', kolId: $kolId);
        }

        $this->dispatch('scraper-status-updated');
    }

    public function dismiss(): void
    {
        $this->runIds = [];
        $this->contentId = null;
        $this->job = null;
        $this->elapsed = 0;

        $this->dispatch('scraper-status-updated');
    }

    /**
     * Re-queue only the social accounts that failed in the last batch.
     */
    public function retryFailed(): void
    {
        $this->ensureCanManageScraping();

        $kolId = $this->job['kol_id'] ?? null;
        $socialIds = $this->job['failed_social_ids'] ?? [];

        if (! $kolId || empty($socialIds)) {
            return;
        }

        $kol = Kol::with('socials')->find($kolId);

        if (! $kol) {
            return;
        }

        $runs = collect($socialIds)
            ->map(function (string $socialId) use ($kol) {
                $social = $kol->socials->firstWhere('id', $socialId);

                return $social
                    ? app(ScrapeDispatcher::class)->dispatch($social, Auth::id())
                    : null;
            })
            ->filter()
            ->values();

        if ($runs->isEmpty()) {
            return;
        }

        $this->attachRuns($runs->pluck('id')->all());
    }

    protected function hydrateJobFromRuns(): void
    {
        if ($this->runIds === []) {
            $this->job = null;
            $this->elapsed = 0;

            return;
        }

        $user = Auth::user();
        $runs = ScrapeRun::with('social.kol')
            ->whereIn('id', $this->runIds)
            ->when($user?->role !== 'admin', fn ($q) => $q->where('requested_by', Auth::id()))
            ->get();

        if ($runs->isEmpty()) {
            $this->runIds = [];
            $this->job = null;
            $this->elapsed = 0;

            return;
        }

        $active = $runs->filter(fn (ScrapeRun $run) => $run->isActive());
        $succeeded = $runs->where('status', ScrapeRun::STATUS_SUCCEEDED)->count();
        $failed = $runs->where('status', ScrapeRun::STATUS_FAILED)->count();
        $aborted = $runs->where('status', ScrapeRun::STATUS_ABORTED)->count();

        $failedSocialIds = $runs
            ->filter(fn (ScrapeRun $run) => in_array($run->status, [
                ScrapeRun::STATUS_FAILED,
                ScrapeRun::STATUS_ABORTED,
            ], true))
            ->pluck('kol_social_id')
            ->unique()
            ->values()
            ->all();

        $latest = $runs->sortByDesc(fn (ScrapeRun $run) => $run->updated_at?->timestamp ?? 0)->first();
        $activeSocial = $active->first()?->social;

        $status = match (true) {
            $active->isNotEmpty() => 'running',
            $failed > 0, $aborted > 0 => 'failed',
            default => 'completed',
        };

        $startedAt = (int) $runs->min(fn (ScrapeRun $run) => ($run->created_at ?? now())->timestamp);

        $targetPlatform = $activeSocial?->platform ?? $latest?->social?->platform;
        $targetUsername = $activeSocial?->username ?? $latest?->social?->username;

        $this->job = [
            'status' => $status,
            'kol_id' => $latest?->social?->kol_id,
            'kol_name' => $latest?->social?->kol?->name ?? 'KOL',
            'platform' => $targetPlatform,
            'username' => $targetUsername,
            'total' => $runs->count(),
            'completed' => $succeeded,
            'failed' => $failed + $aborted,
            'failed_social_ids' => $failedSocialIds,
            'message' => $this->buildMessage(
                $status,
                $succeeded,
                $failed + $aborted,
                $runs->count(),
                $targetPlatform,
                $targetUsername,
            ),
            'started_at' => $startedAt,
        ];

        $this->elapsed = max(0, time() - $startedAt);
    }

    protected function hydrateJobFromContent(): void
    {
        if (! $this->contentId) {
            $this->job = null;
            $this->elapsed = 0;
            return;
        }

        $content = Content::with(['campaignKol.kol', 'campaignKol.campaign'])
            ->find($this->contentId);

        if (! $content) {
            $this->contentId = null;
            $this->job = null;
            $this->elapsed = 0;
            return;
        }

        $status = match ($content->scrape_status) {
            'in_progress', 'scheduled' => 'running',
            'completed' => 'completed',
            default => 'failed',
        };

        $kolName = $content->campaignKol?->kol?->name ?? 'Konten H+7';
        $platformLabel = ucfirst((string) $content->platform);
        $startedAt = (int) ($content->updated_at ?? now())->timestamp;

        $this->job = [
            'status' => $status,
            'is_content' => true,
            'kol_id' => $content->campaignKol?->kol_id,
            'kol_name' => "H+7: {$kolName}",
            'platform' => $content->platform,
            'username' => $content->campaignKol?->campaign?->name ?? $platformLabel,
            'total' => 1,
            'completed' => $status === 'completed' ? 1 : 0,
            'failed' => $status === 'failed' ? 1 : 0,
            'failed_social_ids' => [],
            'message' => match ($status) {
                'running' => "Mengambil metrik & komentar {$platformLabel}...",
                'completed' => "Metrik {$platformLabel} ({$kolName}) berhasil diperbarui.",
                default => "Scraping {$platformLabel} gagal. Pastikan tautan publik & token Apify valid.",
            },
            'started_at' => $startedAt,
        ];

        $this->elapsed = max(0, time() - $startedAt);
    }

    protected function buildMessage(
        string $status,
        int $succeeded,
        int $failed,
        int $total,
        ?string $platform,
        ?string $username,
    ): string {
        if ($status === 'running') {
            if ($total > 1) {
                return "Menyelesaikan {$succeeded} dari {$total} akun...";
            }

            return 'Mengambil data '.ucfirst($platform ?? 'profil')
                .' (@'.($username ?? '').')';
        }

        if ($status === 'completed') {
            if ($total > 1) {
                return "{$succeeded} akun berhasil diperbarui.";
            }

            $cleanUser = ltrim(trim((string) $username), '@');
            return $cleanUser !== ''
                ? "Data @{$cleanUser} berhasil diperbarui."
                : 'Data profil berhasil diperbarui.';
        }

        return $total > 1
            ? "{$failed} dari {$total} akun gagal diperbarui."
            : 'Scraping gagal diselesaikan. Silakan coba lagi.';
    }

    public function render()
    {
        return view('livewire.components.scraper-toast');
    }
}
