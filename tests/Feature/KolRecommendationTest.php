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

    AppSetting::set('gemini_api_key', 'mock_gemini_key_123', true);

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

    // 3. Test filter via Livewire pipeline component
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('openRecommendationModal')
        ->set('filterPlatform', 'tiktok')
        ->set('filterTier', 'nano_micro')
        ->set('filterBudgetCap', '2.000.000')
        ->call('generateRecommendation')
        ->assertSee('TikTok Nano Creator')
        ->assertDontSee('Instagram Middle Creator');
});
