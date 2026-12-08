<?php

namespace App\Services\Scraper;

use App\Jobs\StartScrapeRun;
use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\ScrapeRun;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;

class ScrapeDispatcher
{
    /**
     * Queued jobs normally finish within a few minutes. If a run is older than
     * this without finishing, a worker or Apify run was probably lost.
     */
    public const STALE_AFTER_MINUTES = 10;

    /**
     * Queue a scrape for one social account, reusing an active run if one exists.
     */
    public function dispatch(KolSocial $social, ?string $requestedBy = null): ScrapeRun
    {
        if (! app(ProfileScraperService::class)->hasConfiguredToken()) {
            throw new \RuntimeException('Token Apify belum dikonfigurasi di Pengaturan API.');
        }

        $existing = ScrapeRun::query()
            ->where('kol_social_id', $social->id)
            ->active()
            ->first();

        if ($existing) {
            if (! $existing->created_at || $existing->created_at->gte(now()->subMinutes(self::STALE_AFTER_MINUTES))) {
                return $existing;
            }

            // Do not let a lost worker block this account forever.
            if ($existing->actor_id && $existing->apify_run_id) {
                app(ProfileScraperService::class)->abortActorRun($existing->actor_id, $existing->apify_run_id);
            }

            $existing->update([
                'status' => ScrapeRun::STATUS_FAILED,
                'error' => 'Run scraping kedaluwarsa (lebih dari '.self::STALE_AFTER_MINUTES.' menit).',
                'finished_at' => now(),
            ]);
        }

        if ($requestedBy !== null) {
            $rateKey = "scrape-dispatch:{$requestedBy}";

            if (RateLimiter::tooManyAttempts($rateKey, 15)) {
                $seconds = RateLimiter::availableIn($rateKey);
                throw new \RuntimeException("Terlalu banyak permintaan scraping. Coba lagi dalam {$seconds} detik.");
            }

            RateLimiter::hit($rateKey, 60);
        }

        try {
            $run = ScrapeRun::create([
                'kol_social_id' => $social->id,
                'requested_by' => $requestedBy,
                'status' => ScrapeRun::STATUS_QUEUED,
            ]);
        } catch (QueryException $e) {
            // A concurrent request created the active run first.
            $existing = ScrapeRun::query()
                ->where('kol_social_id', $social->id)
                ->active()
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $e;
        }

        StartScrapeRun::dispatch($run->id);

        return $run;
    }

    /**
     * Queue a scrape for every platform on a KOL (or one specific platform).
     *
     * @return Collection<int, ScrapeRun>
     */
    public function dispatchForKol(
        Kol $kol,
        ?string $requestedBy = null,
        ?string $socialId = null,
    ): Collection {
        $kol->loadMissing('socials');

        $socials = $socialId
            ? $kol->socials->where('id', $socialId)
            : $kol->socials;

        return $socials
            ->map(fn (KolSocial $social) => $this->dispatch($social, $requestedBy))
            ->values();
    }
}
