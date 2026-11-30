<?php

namespace App\Console\Commands;

use App\Models\Content;
use App\Services\Scraper\ContentScraperService;
use Illuminate\Console\Command;

class RunH7TrackingCommand extends Command
{
    protected $signature = 'kolab:run-h7-tracking {--limit=20 : Maximum number of due contents to scrape}';

    protected $description = 'Scrape post metrics via Apify for published contents reaching H+7 due date';

    public function handle(ContentScraperService $scraper): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $today = now()->toDateString();

        $dueContents = Content::query()
            ->whereIn('scrape_status', ['pending', 'scheduled'])
            ->whereDate('scrape_due_at', '<=', $today)
            ->orderBy('scrape_due_at')
            ->limit($limit)
            ->get();

        if ($dueContents->isEmpty()) {
            $this->info('No due H+7 contents to scrape.');
            return self::SUCCESS;
        }

        $succeeded = 0;
        $failed = 0;

        foreach ($dueContents as $content) {
            $result = $scraper->scrapeContent($content);
            if ($result['success']) {
                $succeeded++;
                $this->line("[OK] {$content->platform} {$content->content_url}");
            } else {
                $failed++;
                $this->warn("[FAIL] {$content->platform} {$content->content_url}: {$result['message']}");
            }
        }

        $this->info("H+7 tracking finished: {$succeeded} succeeded, {$failed} failed.");

        return self::SUCCESS;
    }
}
