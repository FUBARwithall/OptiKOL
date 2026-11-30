<?php

namespace App\Jobs;

use App\Models\ScrapeRun;
use App\Services\Scraper\ProfileScraperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Throwable;

class PollScrapeRun implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    /**
     * Polling uses release() while Apify is still running, so the attempt
     * counter is not a useful limit. retryUntil() guards the total runtime.
     */
    public int $tries = 0;

    public int $timeout = 45;

    public array $backoff = [5, 10, 20];

    public const MAX_RUNTIME_SECONDS = 300;

    public function __construct(public string $scrapeRunId) {}

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addMinutes(6);
    }

    /**
     * A retry of StartScrapeRun can queue a second poll. Only one poll may
     * run per scrape at a time.
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping($this->scrapeRunId))
                ->releaseAfter(5)
                ->expireAfter(60),
        ];
    }

    public function handle(ProfileScraperService $scraper): void
    {
        $run = ScrapeRun::with('social.kol')->find($this->scrapeRunId);

        if (! $run || ! $run->isActive()) {
            return;
        }

        if (! $run->actor_id || ! $run->apify_run_id) {
            $run->update([
                'status' => ScrapeRun::STATUS_FAILED,
                'error' => 'Apify run belum dimulai.',
                'finished_at' => now(),
            ]);

            return;
        }

        $startedAt = $run->started_at ?? $run->created_at;
        $elapsed = $startedAt ? $startedAt->diffInSeconds(now()) : 0;

        if ($elapsed >= self::MAX_RUNTIME_SECONDS) {
            $scraper->abortActorRun($run->actor_id, $run->apify_run_id);

            $run->update([
                'status' => ScrapeRun::STATUS_FAILED,
                'error' => 'Scraping timeout (melebihi 5 menit).',
                'finished_at' => now(),
            ]);

            return;
        }

        $result = $scraper->checkActorRun(
            $run->actor_id,
            $run->apify_run_id,
            $run->social->platform,
            $run->social->username,
        );

        if (($result['status'] ?? null) === 'RUNNING') {
            // Release the worker instead of sleeping inside the job.
            $this->release(5);

            return;
        }

        if (($result['status'] ?? null) === 'SUCCEEDED' && ! empty($result['metrics'])) {
            $metrics = $result['metrics'];

            $applied = DB::transaction(function () use ($scraper, $run, $metrics) {
                $applied = $scraper->applyMetrics($run->social->kol, $run->social, $metrics);

                if ($applied) {
                    $run->update([
                        'status' => ScrapeRun::STATUS_SUCCEEDED,
                        'metrics' => $metrics,
                        'error' => null,
                        'finished_at' => now(),
                    ]);
                }

                return $applied;
            });

            if (! $applied) {
                $run->update([
                    'status' => ScrapeRun::STATUS_FAILED,
                    'metrics' => $metrics,
                    'error' => $metrics['message'] ?? 'Tidak ada data yang bisa diterapkan.',
                    'finished_at' => now(),
                ]);
            }

            return;
        }

        $run->update([
            'status' => ScrapeRun::STATUS_FAILED,
            'error' => $result['message'] ?? 'Scraping gagal diselesaikan.',
            'finished_at' => now(),
        ]);
    }

    public function failed(Throwable $exception): void
    {
        $run = ScrapeRun::find($this->scrapeRunId);

        if (! $run || ! $run->isActive()) {
            return;
        }

        if ($run->actor_id && $run->apify_run_id) {
            app(ProfileScraperService::class)->abortActorRun($run->actor_id, $run->apify_run_id);
        }

        $run->update([
            'status' => ScrapeRun::STATUS_FAILED,
            'error' => $exception->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
