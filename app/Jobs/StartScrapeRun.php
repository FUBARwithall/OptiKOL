<?php

namespace App\Jobs;

use App\Models\ScrapeRun;
use App\Services\Scraper\ProfileScraperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

class StartScrapeRun implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public int $timeout = 45;

    public function __construct(public string $scrapeRunId) {}

    public function handle(ProfileScraperService $scraper): void
    {
        $run = ScrapeRun::with('social')->find($this->scrapeRunId);

        if (! $run) {
            return;
        }

        // A previous attempt may have started the actor but been interrupted
        // before queuing the poll job. Continue polling instead of starting
        // a second (paid) Apify run.
        if ($run->status === ScrapeRun::STATUS_RUNNING && $run->apify_run_id && $run->actor_id) {
            PollScrapeRun::dispatch($run->id)->delay(now()->addSeconds(5));

            return;
        }

        if (! in_array($run->status, [ScrapeRun::STATUS_QUEUED, ScrapeRun::STATUS_RUNNING], true)) {
            return;
        }

        $run->update([
            'status' => ScrapeRun::STATUS_RUNNING,
            'attempt' => $run->attempt + 1,
            'started_at' => $run->started_at ?? now(),
            'error' => null,
        ]);

        $result = $scraper->startActorRun($run->social->platform, $run->social->username);

        if (! ($result['success'] ?? false)) {
            $run->update([
                'status' => ScrapeRun::STATUS_FAILED,
                'error' => $result['message'] ?? 'Gagal memulai scraping.',
                'finished_at' => now(),
            ]);

            return;
        }

        $run->update([
            'actor_id' => $result['actor_id'],
            'apify_run_id' => $result['run_id'],
        ]);

        PollScrapeRun::dispatch($run->id)->delay(now()->addSeconds(5));
    }

    public function failed(Throwable $exception): void
    {
        $run = ScrapeRun::find($this->scrapeRunId);

        if (! $run || ! $run->isActive()) {
            return;
        }

        $run->update([
            'status' => ScrapeRun::STATUS_FAILED,
            'error' => $exception->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
