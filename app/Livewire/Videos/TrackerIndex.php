<?php

namespace App\Livewire\Videos;

use App\Jobs\ScrapeContentJob;
use App\Models\Content;
use App\Models\ContentMetric;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class TrackerIndex extends Component
{
    use WithPagination, Toast;

    public string $search = '';
    public string $platformFilter = 'all';
    public string $statusFilter = 'all';

    protected $listeners = [
        'content-scraped' => '$refresh',
        'scraper-status-updated' => '$refresh',
    ];

    protected $queryString = [
        'search' => ['except' => ''],
        'platformFilter' => ['except' => 'all'],
        'statusFilter' => ['except' => 'all'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPlatformFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function triggerScrape(string $contentId): void
    {
        if (! app(\App\Services\Scraper\ProfileScraperService::class)->hasConfiguredToken()) {
            $this->error('Token Apify belum dikonfigurasi. Silakan isi di menu Pengaturan API.');
            return;
        }

        $content = Content::with('campaignKol.kol')->find($contentId);
        if (! $content) {
            $this->error('Konten tidak ditemukan.');
            return;
        }

        $content->update(['scrape_status' => 'in_progress']);
        ScrapeContentJob::dispatch($content->id);

        $this->dispatch('content-scrape-started', contentId: $content->id);
        $this->info("Scraping H+7 {$content->platform} berjalan di latar belakang...");
    }

    public function render()
    {
        $query = Content::query()
            ->with(['campaignKol.campaign', 'campaignKol.kol', 'campaignTask', 'metrics', 'llmEvaluations'])
            ->when($this->search, function (Builder $q) {
                $q->where(function ($sub) {
                    $sub->whereHas('campaignKol.kol', fn($k) => $k->where('name', 'ilike', "%{$this->search}%")->orWhere('username', 'ilike', "%{$this->search}%"))
                        ->orWhereHas('campaignKol.campaign', fn($c) => $c->where('name', 'ilike', "%{$this->search}%"))
                        ->orWhereHas('campaignTask', fn($t) => $t->where('title', 'ilike', "%{$this->search}%"))
                        ->orWhere('content_url', 'ilike', "%{$this->search}%");
                });
            })
            ->when($this->platformFilter !== 'all', fn($q) => $q->where('platform', $this->platformFilter))
            ->when($this->statusFilter !== 'all', fn($q) => $q->where('scrape_status', $this->statusFilter))
            ->latest('published_at');

        $contents = $query->paginate(10);

        // KPI Counts
        $totalTracked = Content::count();
        $pendingScrapes = Content::whereIn('scrape_status', ['pending', 'scheduled'])->count();
        $completedScrapes = Content::where('scrape_status', 'completed')->count();
        $totalViewsTracked = (int) ContentMetric::sum('views');

        return view('livewire.videos.tracker-index', [
            'contents' => $contents,
            'totalTracked' => $totalTracked,
            'pendingScrapes' => $pendingScrapes,
            'completedScrapes' => $completedScrapes,
            'totalViewsTracked' => $totalViewsTracked,
        ])->layout('layouts.app');
    }
}
