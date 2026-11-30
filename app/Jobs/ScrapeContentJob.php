<?php

namespace App\Jobs;

use App\Models\Content;
use App\Services\Scraper\ContentScraperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ScrapeContentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 130;

    public function __construct(public string $contentId)
    {
    }

    public function handle(ContentScraperService $scraper): void
    {
        $content = Content::find($this->contentId);

        if (! $content) {
            return;
        }

        $scraper->scrapeContent($content);
    }
}
