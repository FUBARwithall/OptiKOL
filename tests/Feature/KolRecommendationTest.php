<?php

use App\Livewire\Campaigns\Pipeline;
use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\Persona;
use App\Models\Product;
use App\Models\User;
use App\Services\KolRecommendationService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'admin',
    ]);
    $this->actingAs($this->user);
});

test('recommendation service accurately computes multi-criteria scores for candidate kols', function () {
    $service = new KolRecommendationService();

    $product = Product::create([
        'name' => 'Torch Kanzaki 30L',
        'category' => 'Travel Backpack',
        'price' => 589000,
    ]);

    $persona = Persona::create([
        'name' => 'Urban Traveler',
        'category' => 'Travel',
    ]);

    $campaign = Campaign::create([
        'name' => 'Torch Kanzaki Launch',
        'objective' => 'Promosi tas backpack Urban Traveler',
        'budget' => 25000000,
        'created_by' => $this->user->id,
    ]);
    $campaign->products()->attach($product->id);

    // KOL 1: High match (persona matches, worth_it CPM, high ER)
    $kolHigh = Kol::create([
        'name' => 'Rangga Traveler',
        'follower_count' => 85000,
        'rate_card' => 3000000,
        'is_active' => true,
    ]);
    $kolHigh->personas()->attach($persona->id);
    $kolHigh->products()->attach($product->id);

    // Create a social with high views so CPM is calculated
    $kolHigh->socials()->create([
        'platform' => 'tiktok',
        'username' => 'ranggatravel',
        'profile_url' => 'https://www.tiktok.com/@ranggatravel',
        'avg_views' => 350000,
        'engagement_rate' => 5.2,
    ]);
    $kolHigh->save(); // Triggers boot CPM calculation

    $scoreResult = $service->calculateKolScore($kolHigh, $campaign);

    expect($scoreResult['total'])->toBeGreaterThanOrEqual(80.0);
    expect($scoreResult['persona'])->toBe(100.0);
    expect($scoreResult['cpm'])->toBe(100); // worth_it CPM
    expect($scoreResult['performance'])->toBe(100); // ER >= 4.0
});

test('recommendation service excludes already assigned kols and respects budget knapsack', function () {
    $service = new KolRecommendationService();

    $campaign = Campaign::create([
        'name' => 'Backpack Campaign',
        'budget' => 10000000, // 10 million budget
        'created_by' => $this->user->id,
    ]);

    $kol1 = Kol::create([
        'name' => 'KOL Satu',
        'rate_card' => 4000000,
        'is_active' => true,
    ]);
    $kol2 = Kol::create([
        'name' => 'KOL Dua',
        'rate_card' => 5000000,
        'is_active' => true,
    ]);
    $kol3 = Kol::create([
        'name' => 'KOL Tiga',
        'rate_card' => 6000000,
        'is_active' => true,
    ]);

    // Assign KOL 1 to campaign beforehand
    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol1->id,
        'deal_status' => 'contacted',
        'agreed_rate' => 4000000,
    ]);

    $recommendations = $service->getRecommendations($campaign);

    expect($recommendations['has_candidates'])->toBeTrue();

    // kol1 should NOT be in candidates list
    $candidateIds = collect($recommendations['candidates'])->pluck('kol.id')->all();
    expect($candidateIds)->not->toContain($kol1->id);
    expect($candidateIds)->toContain($kol2->id);
    expect($candidateIds)->toContain($kol3->id);

    // Remaining available budget: 10M - 4M = 6M
    // Bundle should select kol2 (5M <= 6M), but not kol3 (5M + 6M = 11M > 6M)
    $bundleIds = collect($recommendations['bundle'])->pluck('kol.id')->all();
    expect($bundleIds)->toContain($kol2->id);
    expect($bundleIds)->not->toContain($kol3->id);
});

test('recommendation service provides deterministic heuristic narrative when gemini key is missing', function () {
    $service = new KolRecommendationService();

    AppSetting::where('key', 'gemini_api_key')->delete();
    \App\Models\LlmConnection::query()->delete();

    $campaign = Campaign::create([
        'name' => 'Torch Weekend Commute',
        'budget' => 15000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'Bagas Commuter',
        'rate_card' => 3000000,
        'is_active' => true,
    ]);

    $recommendations = $service->getRecommendations($campaign);

    expect($recommendations['ai_rationale'])->not->toBeNull();
    expect($recommendations['ai_rationale']['source'])->toBe('heuristic');
    expect($recommendations['ai_rationale']['executive_summary'])->toContain($campaign->name);
    expect($recommendations['ai_rationale']['roles'])->toHaveKey($kol->id);
});

test('recommendation service successfully calls gemini api when api key is provided', function () {
    $service = new KolRecommendationService();

    \App\Models\LlmConnection::create([
        'provider' => 'gemini',
        'api_key' => 'mock_gemini_key_123',
        'selected_model' => 'gemini-3-flash-preview',
        'is_active' => true,
    ]);

    $campaign = Campaign::create([
        'name' => 'Torch Traveling Series',
        'budget' => 20000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'Ferry Backpacker',
        'rate_card' => 4000000,
        'is_active' => true,
    ]);

    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'executive_summary' => 'Strategi difokuskan pada awareness tas ransel tahan air dengan KOL spesialis traveling outdoor.',
                                    'creative_angle' => 'Tunjukkan fitur kompartemen laptop saat commuting hujan deras.',
                                    'strategic_roles' => [
                                        [
                                            'kol_id' => $kol->id,
                                            'role_title' => 'Hero Outdoor Explorer',
                                            'role_rationale' => 'Pakar ulasan tas gunung & backpack urban dengan engagement tinggi.',
                                        ]
                                    ]
                                ])
                            ]
                        ]
                    ]
                ]
            ]
        ], 200)
    ]);

    $recommendations = $service->getRecommendations($campaign);

    expect($recommendations['ai_rationale']['source'])->toBe('gemini');
    expect($recommendations['ai_rationale']['executive_summary'])->toContain('tas ransel tahan air');
    expect($recommendations['ai_rationale']['roles'][$kol->id]['title'])->toBe('Hero Outdoor Explorer');
});

test('pipeline livewire component triggers recommendation modal and assigns kols to pipeline', function () {
    $campaign = Campaign::create([
        'name' => 'Torch Crossbody Series',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $this->user->id,
    ]);

    $kolA = Kol::create([
        'name' => 'KOL Rekomendasi Alpha',
        'rate_card' => 2500000,
        'is_active' => true,
    ]);
    $kolB = Kol::create([
        'name' => 'KOL Rekomendasi Beta',
        'rate_card' => 3500000,
        'is_active' => true,
    ]);

    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->assertSet('showRecommendationModal', false)
        ->call('openRecommendationModal')
        ->assertSet('showRecommendationModal', true)
        ->assertSet('isGenerating', true)
        ->call('generateRecommendation')
        ->assertSet('isGenerating', false)
        ->assertSee('Rekomendasi Paket KOL untuk Torch Crossbody Series')
        ->assertSee('KOL Rekomendasi Alpha')
        ->assertSee('KOL Rekomendasi Beta')
        // Test assigning selected candidates
        ->call('assignSelectedToPipeline')
        ->assertSet('showRecommendationModal', false);

    // Verify deals were created in database with contacted status
    expect(CampaignKol::where('campaign_id', $campaign->id)->where('kol_id', $kolA->id)->exists())->toBeTrue();
    expect(CampaignKol::where('campaign_id', $campaign->id)->where('kol_id', $kolB->id)->exists())->toBeTrue();

    $deal = CampaignKol::where('campaign_id', $campaign->id)->where('kol_id', $kolA->id)->first();
    expect($deal->deal_status)->toBe('contacted');
    expect((float)$deal->agreed_rate)->toBe(2500000.0);
});

test('recommendation service and pipeline filter by platform, tier, and budget cap', function () {
    $service = new KolRecommendationService();

    $campaign = Campaign::create([
        'name' => 'Torch Travel Filter Test',
        'budget' => 30000000,
        'created_by' => $this->user->id,
    ]);

    // KOL 1: TikTok nano
    $kolTiktok = Kol::create([
        'name' => 'TikTok Nano Creator',
        'follower_count' => 5000,
        'rate_card' => 500000,
        'is_active' => true,
    ]);
    $kolTiktok->socials()->create([
        'platform' => 'tiktok',
        'username' => 'tknano',
        'profile_url' => 'https://tiktok.com/@tknano',
        'avg_views' => 20000,
    ]);

    // KOL 2: Instagram middle
    $kolInstagram = Kol::create([
        'name' => 'Instagram Middle Creator',
        'follower_count' => 200000,
        'rate_card' => 5000000,
        'is_active' => true,
    ]);
    $kolInstagram->socials()->create([
        'platform' => 'instagram',
        'username' => 'igmiddle',
        'profile_url' => 'https://instagram.com/igmiddle',
        'avg_views' => 80000,
    ]);

    // 1. Filter by platform TikTok only
    $tiktokRecs = $service->getRecommendations($campaign, ['platform' => 'tiktok']);
    $tiktokCandidateIds = collect($tiktokRecs['candidates'])->pluck('kol.id')->all();
    expect($tiktokCandidateIds)->toContain($kolTiktok->id);
    expect($tiktokCandidateIds)->not->toContain($kolInstagram->id);

    // 2. Filter by tier middle_macro only
    $tierRecs = $service->getRecommendations($campaign, ['tier' => 'middle_macro']);
    $tierCandidateIds = collect($tierRecs['candidates'])->pluck('kol.id')->all();
    expect($tierCandidateIds)->toContain($kolInstagram->id);
    expect($tierCandidateIds)->not->toContain($kolTiktok->id);

    // 3. Test multi-select checkbox filters via Livewire pipeline component
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('openRecommendationModal')
        ->set('filterPlatforms', ['tiktok'])
        ->set('filterTiers', ['nano', 'micro_b', 'micro_a'])
        ->set('filterBudgetCap', '2.000.000')
        ->call('generateRecommendation')
        ->assertSee('TikTok Nano Creator')
        ->assertDontSee('Instagram Middle Creator');
});

test('recommendation service uses platform-specific metrics when platform filter is set', function () {
    $service = new KolRecommendationService();

    $campaign = Campaign::create([
        'name' => 'Platform Specific Campaign',
        'budget' => 15000000,
        'created_by' => $this->user->id,
    ]);

    // KOL has 0 parent rate_card, only platform-specific rate_cards
    $kol = Kol::create([
        'name' => 'Multi Platform Creator',
        'follower_count' => 150000,
        'rate_card' => 0,
        'is_active' => true,
    ]);

    // TikTok: cheap, high views, high ER => worth_it CPM (2.000.000 / 400.000 * 1000 = 5.000)
    $kol->socials()->create([
        'platform' => 'tiktok',
        'username' => 'multi_tt',
        'profile_url' => 'https://tiktok.com/@multi_tt',
        'follower_count' => 80000,
        'rate_card' => 2000000,
        'avg_views' => 400000,
        'engagement_rate' => 5.0,
        'cpm_calculated' => 5000,
        'cpm_status' => 'worth_it',
    ]);

    // Instagram: expensive, low views, low ER => gagal CPM (6.000.000 / 50.000 * 1000 = 120.000)
    $kol->socials()->create([
        'platform' => 'instagram',
        'username' => 'multi_ig',
        'profile_url' => 'https://instagram.com/multi_ig',
        'follower_count' => 200000,
        'rate_card' => 6000000,
        'avg_views' => 50000,
        'engagement_rate' => 0.8,
        'cpm_calculated' => 120000,
        'cpm_status' => 'gagal',
    ]);

    $ttRecs = $service->getRecommendations($campaign, ['platform' => 'tiktok']);
    $igRecs = $service->getRecommendations($campaign, ['platform' => 'instagram']);

    expect($ttRecs['has_candidates'])->toBeTrue();
    expect($igRecs['has_candidates'])->toBeTrue();

    $ttCandidate = $ttRecs['candidates'][0];
    $igCandidate = $igRecs['candidates'][0];

    expect($ttCandidate['effective_metrics']['rate_card'])->toBe(2000000.0);
    expect($ttCandidate['effective_metrics']['tier'])->toBe('micro_a'); // 80k followers on TikTok
    expect($ttCandidate['scores']['cpm'])->toBe(100);
    expect($ttCandidate['scores']['performance'])->toBe(100);

    expect($igCandidate['effective_metrics']['rate_card'])->toBe(6000000.0);
    expect($igCandidate['effective_metrics']['tier'])->toBe('middle_b'); // 200k followers on IG
    expect($igCandidate['scores']['cpm'])->toBe(10);
    expect($igCandidate['scores']['performance'])->toBe(30);

    expect($ttCandidate['total_score'])->toBeGreaterThan($igCandidate['total_score']);
});

test('knapsack bundle optimizer picks higher total-value combination over naive greedy top-1', function () {
    $service = new KolRecommendationService();

    $campaign = Campaign::create([
        'name' => 'Knapsack Value Max Campaign',
        'budget' => 10000000,
        'created_by' => $this->user->id,
    ]);

    // Expensive KOL: score slightly higher (worth_it + ER >= 4.0)
    $kolExpensive = Kol::create([
        'name' => 'KOL Mahal',
        'rate_card' => 8000000,
        'is_active' => true,
    ]);
    $kolExpensive->socials()->create([
        'platform' => 'tiktok',
        'username' => 'mahal',
        'profile_url' => 'https://tiktok.com/@mahal',
        'avg_views' => 1000000,
        'engagement_rate' => 4.5,
    ]);
    $kolExpensive->save();

    // Two mid-priced KOLs: each 5M, good CPM + ER >= 3.0 -> combined score (~150) >> single expensive (~85)
    $kolMid1 = Kol::create([
        'name' => 'KOL Hemat Satu',
        'rate_card' => 5000000,
        'is_active' => true,
    ]);
    $kolMid1->socials()->create([
        'platform' => 'tiktok',
        'username' => 'hemat1',
        'profile_url' => 'https://tiktok.com/@hemat1',
        'avg_views' => 400000, // CPM 12.500 -> bagus (85)
        'engagement_rate' => 3.5, // ER -> 85
    ]);
    $kolMid1->save();

    $kolMid2 = Kol::create([
        'name' => 'KOL Hemat Dua',
        'rate_card' => 5000000,
        'is_active' => true,
    ]);
    $kolMid2->socials()->create([
        'platform' => 'tiktok',
        'username' => 'hemat2',
        'profile_url' => 'https://tiktok.com/@hemat2',
        'avg_views' => 400000, // CPM 12.500 -> bagus (85)
        'engagement_rate' => 3.5, // ER -> 85
    ]);
    $kolMid2->save();

    $recs = $service->getRecommendations($campaign, ['budget_cap' => 10000000, 'max_bundle' => 5]);
    $bundleIds = collect($recs['bundle'])->pluck('kol.id')->all();

    expect($bundleIds)->toContain($kolMid1->id);
    expect($bundleIds)->toContain($kolMid2->id);
    expect($bundleIds)->not->toContain($kolExpensive->id);
    expect($recs['metrics']['total_cost'])->toBe(10000000.0);
});

test('content performance scoring prioritizes View > Likes > Comment > Saves > Shares', function () {
    $service = new KolRecommendationService();

    $campaign = Campaign::create([
        'name' => 'Priority Engagement Test',
        'budget' => 20000000,
        'created_by' => $this->user->id,
    ]);

    // KOL A: High Views & Likes (priorities #1 & #2)
    $kolViewLike = Kol::create([
        'name' => 'KOL High View Like',
        'rate_card' => 2000000,
        'is_active' => true,
    ]);
    $socialA = $kolViewLike->socials()->create([
        'platform' => 'tiktok',
        'username' => 'viewlike',
        'profile_url' => 'https://tiktok.com/@viewlike',
        'avg_views' => 600000,
        'cpm_calculated' => 12000,
        'cpm_status' => 'bagus',
    ]);
    $socialA->contents()->create([
        'platform' => 'tiktok',
        'video_id' => 'v_a1',
        'video_url' => 'https://tiktok.com/@viewlike/video/1',
        'sample_rank' => 1,
        'views' => 600000,
        'likes' => 36000, // 6% like rate
        'comments_count' => 600, // 0.1%
        'shares' => 300, // 0.05%
        'raw_data' => ['saves' => 600], // 0.1%
    ]);

    // KOL B: Lower Views & Likes, but high Saves & Shares (priorities #4 & #5)
    $kolSaveShare = Kol::create([
        'name' => 'KOL High Save Share',
        'rate_card' => 2000000,
        'is_active' => true,
    ]);
    $socialB = $kolSaveShare->socials()->create([
        'platform' => 'tiktok',
        'username' => 'saveshare',
        'profile_url' => 'https://tiktok.com/@saveshare',
        'avg_views' => 15000,
        'cpm_calculated' => 12000,
        'cpm_status' => 'bagus',
    ]);
    $socialB->contents()->create([
        'platform' => 'tiktok',
        'video_id' => 'v_b1',
        'video_url' => 'https://tiktok.com/@saveshare/video/1',
        'sample_rank' => 1,
        'views' => 15000,
        'likes' => 75, // 0.5% like rate
        'comments_count' => 15, // 0.1%
        'shares' => 150, // 1.0% share rate (high!)
        'raw_data' => ['saves' => 300], // 2.0% save rate (high!)
    ]);

    $recs = $service->getRecommendations($campaign);
    $rankedIds = collect($recs['candidates'])->pluck('kol.id')->all();

    expect($rankedIds[0])->toBe($kolViewLike->id);
    expect($rankedIds[1])->toBe($kolSaveShare->id);

    $topScores = $recs['candidates'][0]['scores'];
    expect($topScores['content_breakdown']['has_contents'])->toBeTrue();
    expect($topScores['content_breakdown']['avg_views'])->toBe(600000);
    expect($topScores['content_breakdown']['avg_likes'])->toBe(36000);
    expect($topScores['content_breakdown']['avg_saves'])->toBe(600);
});

test('deterministic heuristic fallback is product-agnostic and avoids leftover bag copy', function () {
    $service = new KolRecommendationService();
    AppSetting::where('key', 'gemini_api_key')->delete();
    \App\Models\LlmConnection::query()->delete();

    $product = Product::create([
        'name' => 'Serum Vitamin C',
        'category' => 'Skincare',
        'price' => 149000,
    ]);

    $campaign = Campaign::create([
        'name' => 'Skincare Glow Launch',
        'budget' => 10000000,
        'created_by' => $this->user->id,
    ]);
    $campaign->products()->attach($product->id);

    $kol = Kol::create([
        'name' => 'Beauty Creator',
        'rate_card' => 2000000,
        'is_active' => true,
    ]);
    $kol->socials()->create([
        'platform' => 'tiktok',
        'username' => 'beautycreator',
        'profile_url' => 'https://tiktok.com/@beautycreator',
        'avg_views' => 50000,
    ]);

    $recs = $service->getRecommendations($campaign, ['platform' => 'tiktok']);
    $ai = $recs['ai_rationale'];

    expect($ai['source'])->toBe('heuristic');
    expect($ai['creative_angle'])->toContain('Serum Vitamin C');
    expect($ai['creative_angle'])->not->toContain('resleting');
    expect($ai['creative_angle'])->not->toContain('tas');
});

test('pipeline recommendation modal computes reactive metrics, applies custom rates, and auto-creates tasks when enabled', function () {
    $campaign = Campaign::create([
        'name' => 'Auto Task & Custom Rate Campaign',
        'status' => 'active',
        'budget' => 15000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'Creator Multi',
        'rate_card' => 3000000,
        'is_active' => true,
    ]);
    $kol->socials()->create([
        'platform' => 'tiktok',
        'username' => 'creatormulti_tt',
        'profile_url' => 'https://tiktok.com/@creatormulti_tt',
        'avg_views' => 100000,
        'rate_card' => 2000000,
    ]);
    $kol->socials()->create([
        'platform' => 'instagram',
        'username' => 'creatormulti_ig',
        'profile_url' => 'https://instagram.com/creatormulti_ig',
        'avg_views' => 50000,
        'rate_card' => 2500000,
    ]);

    $component = Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('openRecommendationModal')
        ->set('filterPlatforms', ['tiktok'])
        ->call('generateRecommendation')
        ->set("customRates.{$kol->id}", '500.000');

    expect($component->get('selectedMetrics')['total_cost'])->toBe(500000.0);
    expect($component->get('selectedMetrics')['total_views'])->toBe(100000);

    // Toggle off -> metrics drop to 0
    $component->call('toggleSelectKol', $kol->id);
    expect($component->get('selectedMetrics')['count'])->toBe(0);
    expect($component->get('selectedMetrics')['total_cost'])->toBe(0.0);

    // Toggle back on + enable autoCreateTasks -> assign
    $component->call('toggleSelectKol', $kol->id)
        ->set('autoCreateTasks', true)
        ->call('assignSelectedToPipeline')
        ->assertHasNoErrors()
        ->assertSet('showRecommendationModal', false);

    $deal = CampaignKol::where('campaign_id', $campaign->id)
        ->where('kol_id', $kol->id)
        ->with('tasks')
        ->first();

    expect($deal)->not->toBeNull();
    expect((float) $deal->agreed_rate)->toBe(500000.0);
    expect($deal->tasks)->toHaveCount(1);
    expect($deal->tasks->first()->platform)->toBe('tiktok');
    expect($deal->tasks->first()->content_type)->toBe('tiktok_video');
    expect($deal->tasks->first()->status)->toBe('pending_draft');
});
