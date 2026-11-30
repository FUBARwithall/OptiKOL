<?php

use App\Livewire\Campaigns\Show;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\Kol;
use App\Models\LlmEvaluation;
use App\Models\Product;
use App\Models\User;
use Livewire\Livewire;

test('admin and specialist can view read-only campaign detail page while kol is forbidden', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kolUser = User::factory()->create(['role' => 'kol']);

    $product = Product::create([
        'name' => 'Torch Gaesa 25L',
        'category' => 'Backpack',
        'sku' => 'TRC-GAESA',
        'price' => 390000,
    ]);

    $campaign = Campaign::create([
        'name' => 'Torch ReadOnly Detail Test',
        'status' => 'completed',
        'budget' => 10000000,
        'target_views' => 200000,
        'target_er' => 4.5,
        'objective' => 'Awareness lini backpack harian Torch.',
        'sow' => 'Buat video review 60 detik.',
        'created_by' => $specialist->id,
    ]);
    $campaign->products()->attach($product->id);

    $kol = Kol::create(['name' => 'Feri Detail', 'rate_card' => 2000000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 2000000,
    ]);

    $content = Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'tiktok',
        'content_url' => 'https://tiktok.com/@feridetail/video/1',
        'published_at' => now()->subDays(10)->toDateString(),
        'scrape_due_at' => now()->subDays(3)->toDateString(),
        'scrape_status' => 'completed',
    ]);

    ContentMetric::create([
        'content_id' => $content->id,
        'views' => 125000,
        'likes' => 6200,
        'comments_count' => 180,
        'shares' => 95,
        'engagement_rate' => 5.18,
    ]);

    LlmEvaluation::create([
        'content_id' => $content->id,
        'brief_compliance_score' => 92,
        'rehire_score' => 90,
        'rehire_narrative' => 'Performa sangat baik.',
    ]);

    // RBAC
    $this->actingAs($kolUser)->get(route('campaigns.show', $campaign->id))->assertForbidden();
    $this->actingAs($admin)->get(route('campaigns.show', $campaign->id))->assertOk();

    // Specialist sees full read-only summary, products, KOL, metrics, and LLM score
    $this->actingAs($specialist);

    Livewire::test(Show::class, ['campaignId' => $campaign->id])
        ->assertSee('Torch ReadOnly Detail Test')
        ->assertSee('Terkunci (Read-only)')
        ->assertSee('Awareness lini backpack harian Torch.')
        ->assertSee('Torch Gaesa 25L')
        ->assertSee('Feri Detail')
        ->assertSee('125.000')
        ->assertSee('5.18%')
        ->assertSee('Rehire 90');

    // Named pipeline & broadcast routes still resolve without colliding with {campaignId}
    $this->get(route('campaigns.pipeline'))->assertOk();
    $this->get(route('campaigns.broadcast'))->assertOk();
});
