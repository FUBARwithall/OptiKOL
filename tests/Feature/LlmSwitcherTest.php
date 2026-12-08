<?php

use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\Kol;
use App\Models\LlmConnection;
use App\Models\User;
use App\Services\Analytics\LlmAuditService;
use App\Services\KolRecommendationService;
use App\Services\Llm\LlmException;
use App\Services\Llm\LlmManager;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($this->admin);
});

test('llm manager is unconfigured when no active connection or model is selected', function () {
    $llm = app(LlmManager::class);
    expect($llm->isConfigured())->toBeFalse();

    LlmConnection::create([
        'provider' => 'openai',
        'api_key' => 'sk-only-key',
        'selected_model' => null,
        'is_active' => true,
    ]);

    expect($llm->isConfigured())->toBeFalse();
    expect(fn () => $llm->generateJson('{}'))->toThrow(LlmException::class);
});

test('ping returns available text generation models for gemini, openai, claude, and grok', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/*' => Http::response([
            'models' => [
                ['name' => 'models/gemini-2.5-flash', 'displayName' => 'Gemini 2.5 Flash', 'supportedGenerationMethods' => ['generateContent']],
                ['name' => 'models/text-embedding-004', 'displayName' => 'Embedding', 'supportedGenerationMethods' => ['embedContent']],
            ],
        ], 200),
        'https://api.openai.com/v1/models' => Http::response([
            'data' => [
                ['id' => 'gpt-4o-mini'],
                ['id' => 'text-embedding-3-small'],
                ['id' => 'whisper-1'],
            ],
        ], 200),
        'https://api.anthropic.com/v1/models' => Http::response([
            'data' => [
                ['id' => 'claude-3-5-sonnet-latest', 'display_name' => 'Claude 3.5 Sonnet'],
            ],
        ], 200),
        'https://api.x.ai/v1/models' => Http::response([
            'data' => [
                ['id' => 'grok-3-mini'],
                ['id' => 'grok-2-image'],
            ],
        ], 200),
    ]);

    $llm = app(LlmManager::class);

    $geminiModels = $llm->ping('gemini', 'g-key');
    expect(array_column($geminiModels, 'id'))->toBe(['gemini-2.5-flash']);

    $openaiModels = $llm->ping('openai', 'o-key');
    expect(array_column($openaiModels, 'id'))->toBe(['gpt-4o-mini']);

    $claudeModels = $llm->ping('claude', 'c-key');
    expect(array_column($claudeModels, 'id'))->toBe(['claude-3-5-sonnet-latest']);

    $grokModels = $llm->ping('grok', 'x-key');
    expect(array_column($grokModels, 'id'))->toBe(['grok-3-mini']);
});

test('ping translates 401 and 429 errors cleanly', function () {
    Http::fake([
        'https://api.openai.com/v1/models' => Http::response(['error' => ['message' => 'Incorrect API key']], 401),
        'https://api.x.ai/v1/models' => Http::response(['error' => ['message' => 'Rate limit exceeded']], 429),
    ]);

    $llm = app(LlmManager::class);

    expect(fn () => $llm->ping('openai', 'bad-key'))->toThrow(LlmException::class, 'API Key tidak valid');
    expect(fn () => $llm->ping('grok', 'limit-key'))->toThrow(LlmException::class, 'HTTP 429');
});

test('settings page can switch providers, ping models, select model, and preserve separate keys', function () {
    Http::fake([
        'https://api.openai.com/v1/models' => Http::response([
            'data' => [['id' => 'gpt-4o-mini'], ['id' => 'gpt-4.1']],
        ], 200),
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => '{"ok": true}']]],
        ], 200),
        'https://api.x.ai/v1/models' => Http::response([
            'data' => [['id' => 'grok-3-mini']],
        ], 200),
        'https://api.x.ai/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => '{"ok": true}']]],
        ], 200),
    ]);

    $component = Livewire::test(SettingsIndex::class)
        ->call('switchLlmProvider', 'openai')
        ->set('llmKeys.openai', 'sk-openai-secret')
        ->call('pingLlmConnection')
        ->assertSet('llmAvailableModels.openai', [
            ['id' => 'gpt-4.1', 'name' => 'gpt-4.1'],
            ['id' => 'gpt-4o-mini', 'name' => 'gpt-4o-mini'],
        ])
        ->set('llmModels.openai', 'gpt-4o-mini')
        ->call('saveSettings')
        ->assertHasNoErrors();

    expect(LlmConnection::active()->provider)->toBe('openai');
    expect(LlmConnection::active()->selected_model)->toBe('gpt-4o-mini');

    // Switch to grok, ping, select, save -> openai key remains intact
    $component->call('switchLlmProvider', 'grok')
        ->set('llmKeys.grok', 'xai-grok-secret')
        ->call('pingLlmConnection')
        ->set('llmModels.grok', 'grok-3-mini')
        ->call('saveSettings')
        ->assertHasNoErrors();

    $openai = LlmConnection::where('provider', 'openai')->first();
    $grok = LlmConnection::where('provider', 'grok')->first();

    expect($openai->api_key)->toBe('sk-openai-secret');
    expect($openai->selected_model)->toBe('gpt-4o-mini');
    expect($openai->is_active)->toBeFalse();

    expect($grok->api_key)->toBe('xai-grok-secret');
    expect($grok->selected_model)->toBe('grok-3-mini');
    expect($grok->is_active)->toBeTrue();
});

test('recommendation and audit services route to active non-gemini provider (claude and openai)', function () {
    LlmConnection::create([
        'provider' => 'claude',
        'api_key' => 'sk-ant-test',
        'selected_model' => 'claude-3-5-sonnet-latest',
        'is_active' => true,
    ]);

    $campaign = Campaign::create([
        'name' => 'Claude Strategy Test',
        'budget' => 10000000,
        'created_by' => $this->admin->id,
    ]);
    $kol = Kol::create(['name' => 'KOL Claude', 'rate_card' => 2000000, 'is_active' => true]);

    $recJson = json_encode([
        'executive_summary' => 'Strategi optimal via Claude.',
        'creative_angle' => 'Demo penggunaan langsung 3 detik.',
        'strategic_roles' => [
            ['kol_id' => $kol->id, 'role_title' => 'Hero Hook', 'role_rationale' => 'Reach luas.'],
        ],
    ]);

    Http::fake([
        'https://api.anthropic.com/v1/messages' => Http::response([
            'content' => [['text' => "```json\n{$recJson}\n```"]],
        ], 200),
    ]);

    $recs = app(KolRecommendationService::class)->getRecommendations($campaign);
    expect($recs['ai_rationale']['source'])->toBe('claude');
    expect($recs['ai_rationale']['provider_label'])->toBe('Anthropic Claude');
    expect($recs['ai_rationale']['model'])->toBe('claude-3-5-sonnet-latest');
    expect($recs['ai_rationale']['executive_summary'])->toBe('Strategi optimal via Claude.');

    // Now switch active connection to OpenAI and test LlmAuditService
    LlmConnection::where('provider', 'claude')->update(['is_active' => false]);
    LlmConnection::create([
        'provider' => 'openai',
        'api_key' => 'sk-openai-test',
        'selected_model' => 'gpt-4o-mini',
        'is_active' => true,
    ]);

    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'deal_agreed',
    ]);
    $content = Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'tiktok',
        'content_url' => 'https://tiktok.com/@kol/video/1',
        'published_at' => now()->subDays(7),
        'scrape_due_at' => now(),
        'scrape_status' => 'completed',
    ]);
    ContentMetric::create([
        'content_id' => $content->id,
        'views' => 50000,
        'likes' => 2500,
        'comments_count' => 100,
        'shares' => 50,
        'engagement_rate' => 5.3,
    ]);

    $auditJson = json_encode([
        'sentiment_result' => ['positive' => 80, 'neutral' => 15, 'negative' => 5, 'spam' => 0],
        'brief_compliance_score' => 92,
        'brief_compliance_details' => [],
        'rehire_score' => 88,
        'rehire_narrative' => 'Layak rehire via OpenAI audit.',
    ]);

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => $auditJson]]],
        ], 200),
    ]);

    $auditResult = app(LlmAuditService::class)->evaluateContent($content);
    expect($auditResult['success'])->toBeTrue();
    expect($auditResult['evaluation']->model_version)->toBe('gpt-4o-mini');
    expect((float) $auditResult['evaluation']->rehire_score)->toBe(88.0);
});

test('gemini listModels filters out nano-banana and image-generation descriptions, and probe rejects arbitrary non-text models like beautiful-valacy', function () {
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/models*' => Http::response([
            'models' => [
                [
                    'name' => 'models/gemini-2.5-flash',
                    'displayName' => 'Gemini 2.5 Flash',
                    'description' => 'Fast text and reasoning model.',
                    'supportedGenerationMethods' => ['generateContent'],
                ],
                [
                    'name' => 'models/nano-banana-pro-preview',
                    'displayName' => 'Nano Banana Pro',
                    'description' => 'Experimental model.',
                    'supportedGenerationMethods' => ['generateContent'],
                ],
                [
                    'name' => 'models/beautiful-valacy-v1',
                    'displayName' => 'Beautiful Valacy',
                    'description' => 'High quality image generation model.',
                    'supportedGenerationMethods' => ['generateContent'],
                ],
            ],
        ], 200),
        'https://generativelanguage.googleapis.com/v1beta/models/beautiful-valacy-v2:generateContent*' => Http::response([
            'error' => ['message' => 'JSON mode is not supported by this image generation model.'],
        ], 400),
    ]);

    $llm = app(LlmManager::class);
    $models = $llm->ping('gemini', 'g-key');

    // Both nano-banana and image-generation description models are filtered out
    expect(array_column($models, 'id'))->toBe(['gemini-2.5-flash']);

    // Even if an arbitrary future model 'beautiful-valacy-v2' slips past listModels, saving rejects it via probe
    Livewire::test(SettingsIndex::class)
        ->call('switchLlmProvider', 'gemini')
        ->set('llmKeys.gemini', 'g-key')
        ->set('llmAvailableModels.gemini', [['id' => 'beautiful-valacy-v2', 'name' => 'Beautiful Valacy v2']])
        ->set('llmModels.gemini', 'beautiful-valacy-v2')
        ->call('saveSettings')
        ->assertHasErrors(['llmModel']);

    expect(LlmConnection::active())->toBeNull();
});


test('settings page fetches and displays apify account identity and monthly usage limits', function () {
    $admin = User::factory()->create(['role' => 'admin', 'approval_status' => 'approved']);
    $this->actingAs($admin);

    Http::fake([
        'https://api.apify.com/v2/users/me' => Http::response([
            'data' => [
                'username' => 'optikol_scraper',
                'email' => 'scraper@optikol.id',
                'plan' => [
                    'id' => 'FREE',
                    'description' => 'Free Plan',
                    'maxMonthlyUsageUsd' => 5.0,
                ],
            ],
        ], 200),
        'https://api.apify.com/v2/users/me/limits' => Http::response([
            'data' => [
                'current' => [
                    'monthlyUsageUsd' => 1.25,
                    'activeActorJobCount' => 1,
                ],
                'limits' => [
                    'maxMonthlyUsageUsd' => 5.0,
                    'maxConcurrentActorJobs' => 5,
                ],
                'monthlyUsageCycle' => [
                    'endAt' => '2026-12-31T23:59:59.000Z',
                ],
            ],
        ], 200),
    ]);

    Livewire::test(\App\Livewire\Settings\Index::class)
        ->set('apifyToken', 'apify_api_valid_token')
        ->call('testApifyConnection')
        ->assertHasNoErrors()
        ->assertSee('@optikol_scraper')
        ->assertSee('scraper@optikol.id')
        ->assertSee('Free Plan')
        ->assertSee('$1.25 / $5.00');
});


test('settings page checks health of all 4 apify actors in parallel', function () {
    $admin = User::factory()->create(['role' => 'admin', 'approval_status' => 'approved']);
    $this->actingAs($admin);

    Http::fake([
        'https://api.apify.com/v2/acts/clockworks~tiktok-scraper' => Http::response([
            'data' => [
                'isDeprecated' => false,
                'stats' => ['publicActorRunStats30Days' => ['TOTAL' => 1000, 'SUCCEEDED' => 985]],
            ],
        ], 200),
        'https://api.apify.com/v2/acts/apify~instagram-scraper' => Http::response([
            'data' => [
                'isDeprecated' => true,
                'stats' => ['publicActorRunStats30Days' => ['TOTAL' => 500, 'SUCCEEDED' => 490]],
            ],
        ], 200),
        'https://api.apify.com/v2/acts/apify~instagram-profile-scraper' => Http::response([
            'data' => [
                'isDeprecated' => false,
                'stats' => ['publicActorRunStats30Days' => ['TOTAL' => 100, 'SUCCEEDED' => 65]],
            ],
        ], 200),
        'https://api.apify.com/v2/acts/streamers~youtube-scraper' => Http::response([], 404),
    ]);

    Livewire::test(\App\Livewire\Settings\Index::class)
        ->set('apifyToken', 'apify_api_valid_token')
        ->call('checkApifyActorsHealth')
        ->assertHasNoErrors()
        ->assertSee('TikTok Scraper')
        ->assertSee('98.5%')
        ->assertSee('Deprecated')
        ->assertSee('Menurun')
        ->assertSee('HTTP 404');
});
