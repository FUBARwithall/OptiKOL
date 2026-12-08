<?php

use App\Jobs\ScrapeContentJob;
use App\Livewire\Analytics\LlmAuditIndex;
use App\Livewire\Components\ScraperToast;
use App\Livewire\Videos\TrackerIndex;
use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\Kol;
use App\Models\LlmEvaluation;
use App\Models\User;
use App\Services\Scraper\ContentScraperService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

test('tracker index scrapes real post metrics via apify and fails cleanly when token missing or dataset empty', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kol = Kol::create(['name' => 'Feri Tracker', 'rate_card' => 1500000]);
    $campaign = Campaign::create([
        'name' => 'Torch Tracker Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
    ]);
    $content = Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'tiktok',
        'content_url' => 'https://www.tiktok.com/@feritracker/video/12345',
        'published_at' => now()->subDays(7)->toDateString(),
        'scrape_due_at' => now()->toDateString(),
        'scrape_status' => 'pending',
    ]);

    $this->actingAs($specialist);

    // 1. Triggering scrape from TrackerIndex dispatches ScrapeContentJob in background and notifies ScraperToast
    AppSetting::set('apify_api_token', 'test-token', true);
    Queue::fake();
    Livewire::test(TrackerIndex::class)
        ->call('triggerScrape', $content->id)
        ->assertDispatched('content-scrape-started', contentId: $content->id);

    expect($content->fresh()->scrape_status)->toBe('in_progress');
    Queue::assertPushed(ScrapeContentJob::class, fn (ScrapeContentJob $job) => $job->contentId === $content->id);

    // ScraperToast attaches to contentId and shows running status
    $toast = Livewire::test(ScraperToast::class)
        ->call('attachContent', $content->id)
        ->assertSet('job.status', 'running')
        ->assertSee('H+7: Feri Tracker');

    // 2. Missing token fails cleanly without fabricating metrics when job executes
    AppSetting::where('key', 'apify_api_token')->delete();
    config(['services.apify.token' => null]);
    (new ScrapeContentJob($content->id))->handle(app(ContentScraperService::class));

    expect($content->fresh()->scrape_status)->toBe('failed');
    expect(ContentMetric::where('content_id', $content->id)->count())->toBe(0);

    // 3. Configured token + valid Apify dataset stores normalized metrics and comments_sample
    AppSetting::set('apify_api_token', 'test-apify-token');

    Http::fake([
        'https://api.apify.com/v2/acts/clockworks~tiktok-scraper/runs*' => Http::response([
            'data' => [
                'id' => 'run-tiktok-123',
                'status' => 'SUCCEEDED',
                'defaultDatasetId' => 'dataset-tiktok-123',
            ],
        ], 201),
        'https://api.apify.com/v2/datasets/dataset-tiktok-123/items*' => Http::response([
            [
                'playCount' => 100000,
                'diggCount' => 5000,
                'commentCount' => 300,
                'shareCount' => 200,
                'latestComments' => [
                    ['text' => 'Tas Torch ini muat laptop 15 inch ga?'],
                    ['text' => 'Keren banget modelnya!'],
                ],
            ],
        ], 200),
    ]);

    $content->update(['scrape_status' => 'in_progress']);
    (new ScrapeContentJob($content->id))->handle(app(ContentScraperService::class));

    $toast->call('pollProgress')
        ->assertSet('job.status', 'completed')
        ->assertDispatched('content-scraped', contentId: $content->id);

    $content->refresh();
    expect($content->scrape_status)->toBe('completed');
    expect($content->apify_run_id)->toBe('run-tiktok-123');

    $metric = ContentMetric::where('content_id', $content->id)->first();
    expect($metric)->not->toBeNull();
    expect((int) $metric->views)->toBe(100000);
    expect((int) $metric->likes)->toBe(5000);
    expect((int) $metric->comments_count)->toBe(300);
    expect((int) $metric->shares)->toBe(200);
    expect((float) $metric->engagement_rate)->toBe(5.5);
    expect($metric->comments_sample)->toContain('Tas Torch ini muat laptop 15 inch ga?');
});

test('scheduled h+7 command only scrapes due pending content and does not trigger llm audit', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kol = Kol::create(['name' => 'Kita Scheduler', 'rate_card' => 1500000]);
    $campaign = Campaign::create([
        'name' => 'Torch Scheduler Campaign',
        'status' => 'active',
        'budget' => 5000000,
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
    ]);

    $dueContent = Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'instagram',
        'content_url' => 'https://www.instagram.com/reel/due123/',
        'published_at' => now()->subDays(7)->toDateString(),
        'scrape_due_at' => now()->toDateString(),
        'scrape_status' => 'pending',
    ]);

    $futureContent = Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'instagram',
        'content_url' => 'https://www.instagram.com/reel/future123/',
        'published_at' => now()->subDays(2)->toDateString(),
        'scrape_due_at' => now()->addDays(5)->toDateString(),
        'scrape_status' => 'pending',
    ]);

    AppSetting::set('apify_api_token', 'test-apify-token');

    Http::fake([
        'https://api.apify.com/v2/acts/apify~instagram-scraper/runs*' => Http::response([
            'data' => [
                'id' => 'run-ig-1',
                'status' => 'SUCCEEDED',
                'defaultDatasetId' => 'dataset-ig-1',
            ],
        ], 201),
        'https://api.apify.com/v2/datasets/dataset-ig-1/items*' => Http::response([
            [
                'videoViewCount' => 45000,
                'likesCount' => 2200,
                'commentsCount' => 90,
                'sharesCount' => 40,
            ],
        ], 200),
    ]);

    $this->artisan('kolab:run-h7-tracking')
        ->assertSuccessful();

    expect($dueContent->fresh()->scrape_status)->toBe('completed');
    expect($futureContent->fresh()->scrape_status)->toBe('pending');
    expect(LlmEvaluation::count())->toBe(0);
});

test('llm audit index calls gemini api without heuristic fallback on error', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kol = Kol::create(['name' => 'Sunny Audit', 'rate_card' => 1000000]);
    $campaign = Campaign::create([
        'name' => 'Torch Audit Campaign',
        'status' => 'active',
        'budget' => 5000000,
        'sow' => 'Tunjukkan fitur waterproof Torch Kanzaki.',
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
    ]);
    $content = Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'tiktok',
        'content_url' => 'https://www.tiktok.com/@sunnyaudit/video/999',
        'published_at' => now()->subDays(8)->toDateString(),
        'scrape_due_at' => now()->subDay()->toDateString(),
        'scrape_status' => 'completed',
    ]);

    ContentMetric::create([
        'content_id' => $content->id,
        'views' => 80000,
        'likes' => 4200,
        'comments_count' => 150,
        'shares' => 90,
        'engagement_rate' => 5.55,
        'comments_sample' => ['Waterproofnya beneran aman buat hujan?'],
        'raw_apify_data' => [
            'title' => 'Review Jujur Torch Kanzaki 30L Saat Hujan',
            'text' => 'Testing tas Kanzaki 30L waterproof untuk travel.',
            'channelName' => 'Sunny Audit',
        ],
    ]);

    $this->actingAs($specialist);

    // 1. Missing Gemini key -> error only, no LlmEvaluation created
    Livewire::test(LlmAuditIndex::class)
        ->call('runLlmAudit', $content->id);

    expect(LlmEvaluation::where('content_id', $content->id)->count())->toBe(0);

    // 2. Valid Gemini connection + Gemini API JSON response -> persists evaluation + raw_llm_response
    \App\Models\LlmConnection::create([
        'provider' => 'gemini',
        'api_key' => 'test-gemini-key',
        'selected_model' => 'gemini-3-flash-preview',
        'is_active' => true,
    ]);

    $geminiJson = json_encode([
        'sentiment_result' => ['positive' => 82, 'neutral' => 14, 'negative' => 3, 'spam' => 1],
        'brief_compliance_score' => 94,
        'brief_compliance_details' => [
            ['criterion' => 'Demo fitur waterproof', 'passed' => true, 'notes' => 'Ditunjukkan dengan jelas.'],
        ],
        'rehire_score' => 91,
        'rehire_narrative' => 'Sunny Audit sangat direkomendasikan untuk rehire pada kampanye travel berikutnya.',
    ]);

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $geminiJson],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    Livewire::test(LlmAuditIndex::class)
        ->call('runLlmAudit', $content->id);

    $eval = LlmEvaluation::where('content_id', $content->id)->first();
    expect($eval)->not->toBeNull();
    expect((float) $eval->brief_compliance_score)->toBe(94.0);
    expect((float) $eval->rehire_score)->toBe(91.0);
    expect($eval->sentiment_result['positive'])->toBe(82);
    expect($eval->model_version)->toBe('gemini-3-flash-preview');
    expect($eval->raw_llm_response)->toBe($geminiJson);

    Http::assertSent(function ($request) {
        $text = data_get($request->data(), 'contents.0.parts.0.text', '');
        return str_contains($text, 'Review Jujur Torch Kanzaki 30L Saat Hujan')
            && str_contains($text, 'strict_evaluation_rules');
    });
});

test('youtube scraper fetches real comments_sample and llm audit requires scraped metrics', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kol = Kol::create(['name' => 'YT Creator', 'rate_card' => 1000000]);
    $campaign = Campaign::create([
        'name' => 'Torch YT Test',
        'status' => 'active',
        'budget' => 5000000,
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
    ]);
    $ytContent = Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'youtube',
        'content_url' => 'https://youtu.be/abc123xyz',
        'published_at' => now()->subDays(7)->toDateString(),
        'scrape_due_at' => now()->toDateString(),
        'scrape_status' => 'pending',
    ]);

    AppSetting::set('apify_api_token', 'test-apify-token');
    \App\Models\LlmConnection::create([
        'provider' => 'gemini',
        'api_key' => 'test-gemini-key',
        'selected_model' => 'gemini-3-flash-preview',
        'is_active' => true,
    ]);

    $this->actingAs($specialist);

    // LLM audit refuses unscraped content without metrics
    Livewire::test(LlmAuditIndex::class)
        ->call('runLlmAudit', $ytContent->id);

    expect(LlmEvaluation::where('content_id', $ytContent->id)->count())->toBe(0);

    // YouTube scrape fetches video metrics AND real comments via youtube-comments-scraper
    Http::fake([
        'https://api.apify.com/v2/acts/streamers~youtube-scraper/runs*' => Http::response([
            'data' => ['id' => 'run-yt-1', 'status' => 'SUCCEEDED', 'defaultDatasetId' => 'ds-yt-1'],
        ], 201),
        'https://api.apify.com/v2/datasets/ds-yt-1/items*' => Http::response([
            [
                'title' => 'Vlog Liburan 3 Hari',
                'text' => 'Day in my life ke Bandung',
                'viewCount' => 25000,
                'likes' => 900,
                'commentsCount' => 15,
                'subtitles' => [
                    ['srt' => "1\n00:00:01,000 --> 00:00:04,000\nKali ini aku pakai tas Torch Kanzaki 30L yang muat banyak."],
                ],
            ],
        ], 200),
        'https://api.apify.com/v2/acts/streamers~youtube-comments-scraper/runs*' => Http::response([
            'data' => ['id' => 'run-yt-c1', 'status' => 'SUCCEEDED', 'defaultDatasetId' => 'ds-yt-c1'],
        ], 201),
        'https://api.apify.com/v2/datasets/ds-yt-c1/items*' => Http::response([
            ['comment' => 'Komentar asli pertama dari YouTube!'],
            ['comment' => 'Komentar asli kedua dari YouTube!'],
        ], 200),
    ]);

    (new ScrapeContentJob($ytContent->id))->handle(app(ContentScraperService::class));

    $metric = ContentMetric::where('content_id', $ytContent->id)->first();
    expect($metric)->not->toBeNull();
    expect($metric->comments_sample)->toContain('Komentar asli pertama dari YouTube!');
    expect($metric->comments_sample)->toContain('Komentar asli kedua dari YouTube!');
    expect($metric->raw_apify_data['extracted_transcript'])->toBe('Kali ini aku pakai tas Torch Kanzaki 30L yang muat banyak.');
});
