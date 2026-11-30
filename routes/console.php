<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\Kol;
use App\Services\Scraper\ProfileScraperService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('kols:recalculate-aggregates {--kol= : Recalculate one KOL by ID}', function (ProfileScraperService $scraper) {
    $query = Kol::query()->with('socials');

    if ($kolId = $this->option('kol')) {
        $query->whereKey($kolId);
    }

    $count = 0;
    $query->each(function (Kol $kol) use ($scraper, &$count) {
        $scraper->recalculateAggregates($kol);
        $count++;
    });

    $this->info("Recalculated aggregates for {$count} KOL(s).");
})->purpose('Rebuild stored KOL aggregates from platform metrics');

Schedule::command('kolab:run-h7-tracking')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta');
