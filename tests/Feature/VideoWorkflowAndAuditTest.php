<?php

use App\Livewire\Analytics\LlmAuditIndex;
use App\Livewire\Videos\ReviewIndex;
use App\Models\User;
use Livewire\Livewire;

test('authenticated user can view video review drafts page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('videos.reviews'))
        ->assertOk()
        ->assertSee('Video Review &amp; Live Tracker', false);
});

test('authenticated user can view llm content audit page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('analytics.llm-audit'))
        ->assertOk()
        ->assertSee('LLM Content Audit');
});

test('review index livewire component initializes correctly', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(ReviewIndex::class)
        ->assertStatus(200)
        ->assertSet('statusFilter', 'all');
});

test('llm audit index livewire component initializes correctly', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(LlmAuditIndex::class)
        ->assertStatus(200)
        ->assertSet('platformFilter', 'all');
});


test('llm audit modal displays SoW brief and scraped content preview when selecting a content item', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $this->actingAs($user);

    $campaign = \App\Models\Campaign::create([
        'name' => 'Audit Preview Campaign',
        'status' => 'active',
        'sow' => 'Review tas anti air dan sebutkan promo akhir tahun.',
        'created_by' => $user->id,
    ]);
    $kol = \App\Models\Kol::create(['name' => 'Preview Audit KOL']);
    $deal = \App\Models\CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'completed',
    ]);
    $task = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Waterproof Demo',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'brief_notes' => 'Wajib tes siram air 5 detik',
    ]);
    $content = \App\Models\Content::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task->id,
        'platform' => 'tiktok',
        'content_url' => 'https://tiktok.com/@preview/video/1',
        'published_at' => now()->toDateString(),
        'scrape_status' => 'completed',
    ]);
    \App\Models\ContentMetric::create([
        'content_id' => $content->id,
        'views' => 9500,
        'likes' => 450,
        'comments_count' => 25,
        'shares' => 15,
        'engagement_rate' => 5.16,
        'raw_apify_data' => [
            'title' => 'Unboxing Tas Anti Air Torch',
            'text' => 'Beneran tahan hujan deras!',
        ],
        'comments_sample' => [['text' => 'Keren banget'], ['text' => 'Mau beli']],
        'scraped_at' => now(),
    ]);

    Livewire::test(LlmAuditIndex::class)
        ->call('openTriggerModal')
        ->set('triggerContentId', $content->id)
        ->assertSee('Acuan Evaluasi Bot AI')
        ->assertSee('Wajib tes siram air 5 detik')
        ->assertSee('Unboxing Tas Anti Air Torch')
        ->assertSee('9,500 views')
        ->assertSee('2 sampel komentar');
});