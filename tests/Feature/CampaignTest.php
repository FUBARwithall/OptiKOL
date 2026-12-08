<?php

use App\Livewire\Campaigns\Index as CampaignIndex;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('campaign index page renders successfully for authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('campaigns.index'))
        ->assertOk()
        ->assertSeeLivewire(CampaignIndex::class);
});

test('user can create a campaign and sync products', function () {
    $user = User::factory()->create();
    $product1 = Product::create(['name' => 'Gaesa Backpack 20L', 'price' => 389000, 'is_active' => true]);
    $product2 = Product::create(['name' => 'Kashiba Waistbag', 'price' => 199000, 'is_active' => true]);

    $this->actingAs($user);

    Livewire::test(CampaignIndex::class)
        ->set('name', 'Torch Ramadan 2026')
        ->set('objective', 'Meningkatkan awareness tas mudik lebaran')
        ->set('start_date', '2026-03-01')
        ->set('end_date', '2026-03-31')
        ->set('budget', 25000000)
        ->set('target_views', 750000)
        ->set('target_er', 4.5)
        ->set('sow', '1x Video TikTok dan Story repost')
        ->set('selected_product_ids', [$product1->id, $product2->id])
        ->call('save')
        ->assertHasNoErrors();

    $campaign = Campaign::where('name', 'Torch Ramadan 2026')->first();
    expect($campaign)->not->toBeNull();
    expect((float)$campaign->budget)->toBe(25000000.0);
    expect($campaign->target_views)->toBe(750000);
    expect((float)$campaign->target_er)->toBe(4.5);
    expect($campaign->status)->toBe('draft');
    expect($campaign->products)->toHaveCount(2);
});

test('campaign validation fails on invalid dates or negative budget or excessive target er', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // Empty name and negative budget
    Livewire::test(CampaignIndex::class)
        ->set('name', '')
        ->set('budget', -5000)
        ->call('save')
        ->assertHasErrors(['name', 'budget']);

    // End date earlier than start date
    Livewire::test(CampaignIndex::class)
        ->set('name', 'Invalid Campaign')
        ->set('start_date', '2026-05-10')
        ->set('end_date', '2026-05-01')
        ->set('budget', 1000000)
        ->call('save')
        ->assertHasErrors(['end_date']);

    // Target ER > 100%
    Livewire::test(CampaignIndex::class)
        ->set('name', 'Excessive ER Campaign')
        ->set('budget', 1000000)
        ->set('target_er', 150)
        ->call('save')
        ->assertHasErrors(['target_er']);
});

test('user can edit campaign and update product sync', function () {
    $user = User::factory()->create();
    $product1 = Product::create(['name' => 'Produk A', 'is_active' => true]);
    $product2 = Product::create(['name' => 'Produk B', 'is_active' => true]);

    $campaign = Campaign::create([
        'created_by' => $user->id,
        'name' => 'Initial Campaign Name',
        'budget' => 5000000,
        'status' => 'draft',
    ]);
    $campaign->products()->sync([$product1->id]);

    $this->actingAs($user);

    Livewire::test(CampaignIndex::class)
        ->call('openEditModal', $campaign->id)
        ->assertSet('showModal', true)
        ->assertSet('step', 1)
        ->assertSet('name', 'Initial Campaign Name')
        ->assertSet('budget', '5.000.000')
        ->set('name', 'Updated Campaign Name')
        ->set('budget', '7.500.000')
        ->call('nextStep')
        ->assertHasNoErrors()
        ->assertSet('showModal', true)
        ->assertSet('step', 2)
        ->set('selected_product_ids', [$product2->id])
        ->call('nextStep')
        ->assertSet('showModal', true)
        ->assertSet('step', 3)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('showModal', false);

    $campaign->refresh();
    expect($campaign->name)->toBe('Updated Campaign Name');
    expect((float)$campaign->budget)->toBe(7500000.0);
    expect($campaign->products)->toHaveCount(1);
    expect($campaign->products->first()->id)->toBe($product2->id);
});

test('campaign search and status filter work properly', function () {
    $user = User::factory()->create();

    Campaign::create([
        'created_by' => $user->id,
        'name' => 'Awareness Urban Gaesa',
        'objective' => 'Fokus pengguna kereta komuter',
        'budget' => 1000000,
        'status' => 'active',
    ]);

    Campaign::create([
        'created_by' => $user->id,
        'name' => 'Back to Campus 2026',
        'objective' => 'Target mahasiswa baru',
        'budget' => 2000000,
        'status' => 'draft',
    ]);

    $this->actingAs($user);

    // Search by name
    Livewire::test(CampaignIndex::class)
        ->set('search', 'urban')
        ->assertSee('Awareness Urban Gaesa')
        ->assertDontSee('Back to Campus 2026');

    // Search by objective
    Livewire::test(CampaignIndex::class)
        ->set('search', 'mahasiswa')
        ->assertSee('Back to Campus 2026')
        ->assertDontSee('Awareness Urban Gaesa');

    // Filter by status
    Livewire::test(CampaignIndex::class)
        ->set('statusFilter', 'draft')
        ->assertSee('Back to Campus 2026')
        ->assertDontSee('Awareness Urban Gaesa');
});

test('campaign calculates allocated budget from campaign kols correctly', function () {
    $user = User::factory()->create();
    $kol1 = Kol::create(['name' => 'KOL Satu', 'rate_card' => 2000000]);
    $kol2 = Kol::create(['name' => 'KOL Dua', 'rate_card' => 3000000]);

    $campaign = Campaign::create([
        'created_by' => $user->id,
        'name' => 'Awareness Calculation Test',
        'budget' => 10000000,
        'status' => 'active',
    ]);

    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol1->id,
        'deal_status' => 'confirmed',
        'agreed_rate' => 2500000,
    ]);

    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol2->id,
        'deal_status' => 'confirmed',
        'agreed_rate' => 3500000,
    ]);

    $this->actingAs($user);

    Livewire::test(CampaignIndex::class)
        ->assertSee('Awareness Calculation Test')
        ->assertSee('2 KOL')
        // Total budget Rp 10.000.000, Allocated Rp 6.000.000, Remaining Rp 4.000.000
        ->assertSee('Rp 10.000.000')
        ->assertSee('Sisa: Rp 4.000.000');
});

test('delete protection blocks deleting campaign with assigned kols', function () {
    $user = User::factory()->create();
    $kol = Kol::create(['name' => 'KOL Proteksi', 'rate_card' => 1500000]);

    $campaignWithKol = Campaign::create([
        'created_by' => $user->id,
        'name' => 'Campaign With KOL',
        'budget' => 5000000,
        'status' => 'active',
    ]);

    CampaignKol::create([
        'campaign_id' => $campaignWithKol->id,
        'kol_id' => $kol->id,
        'deal_status' => 'negotiating',
        'agreed_rate' => 1500000,
    ]);

    $campaignWithoutKol = Campaign::create([
        'created_by' => $user->id,
        'name' => 'Empty Campaign',
        'budget' => 2000000,
        'status' => 'draft',
    ]);

    $this->actingAs($user);

    // Attempt delete campaign with KOL (should be blocked)
    Livewire::test(CampaignIndex::class)
        ->call('confirmDelete', $campaignWithKol->id)
        ->assertSet('deletingCampaignKolsCount', 1)
        ->call('delete');

    expect(Campaign::find($campaignWithKol->id))->not->toBeNull();

    // Delete empty campaign (should succeed)
    Livewire::test(CampaignIndex::class)
        ->call('confirmDelete', $campaignWithoutKol->id)
        ->assertSet('deletingCampaignKolsCount', 0)
        ->call('delete');

    expect(Campaign::find($campaignWithoutKol->id))->toBeNull();
});

test('campaign status can be updated directly via dropdown', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $campaign = Campaign::create([
        'created_by' => $user->id,
        'name' => 'Status Toggle Campaign',
        'budget' => 10000000,
        'status' => 'draft',
    ]);

    $this->actingAs($user);

    Livewire::test(CampaignIndex::class)
        ->call('updateStatus', $campaign->id, 'active')
        ->assertHasNoErrors();

    expect($campaign->fresh()->status)->toBe('active');
});

test('campaign can be edited from detail show page and respects lock', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $product = Product::create([
        'name' => 'Serum Brightening',
        'category' => 'Skincare',
        'price' => 149000,
    ]);

    $campaign = Campaign::create([
        'created_by' => $user->id,
        'name' => 'Campaign Awal',
        'budget' => 10000000,
        'status' => 'draft',
    ]);

    $this->actingAs($user);

    Livewire::test(\App\Livewire\Campaigns\Show::class, ['campaignId' => $campaign->id])
        ->call('openEditModal')
        ->assertSet('showEditModal', true)
        ->set('editName', 'Campaign Diperbarui')
        ->set('editBudget', '25.000.000')
        ->set('editTargetViews', '500.000')
        ->set('editTargetEr', '4,5')
        ->set('editStatus', 'active')
        ->set('editObjective', 'Meningkatkan awareness produk')
        ->set('editProductIds', [$product->id])
        ->call('saveCampaign')
        ->assertHasNoErrors()
        ->assertSet('showEditModal', false);

    $fresh = $campaign->fresh('products');
    expect($fresh->name)->toBe('Campaign Diperbarui');
    expect((float) $fresh->budget)->toBe(25000000.0);
    expect($fresh->target_views)->toBe(500000);
    expect((float) $fresh->target_er)->toBe(4.5);
    expect($fresh->status)->toBe('active');
    expect($fresh->products->pluck('id')->all())->toBe([$product->id]);

    // Locked campaign cannot open edit modal on Show page
    $fresh->update(['status' => 'completed']);

    Livewire::test(\App\Livewire\Campaigns\Show::class, ['campaignId' => $campaign->id])
        ->call('openEditModal')
        ->assertSet('showEditModal', false);
});
