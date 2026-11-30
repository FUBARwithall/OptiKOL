<?php

use App\Livewire\Campaigns\Broadcast;
use App\Livewire\Campaigns\Pipeline;
use App\Livewire\Kols\Show;
use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\User;
use App\Services\WahaService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'admin',
    ]);
    $this->actingAs($this->user);
});

test('waha service correctly normalizes indonesian phone numbers', function () {
    $service = new WahaService();

    expect($service->formatPhone('081234567890'))->toBe('6281234567890');
    expect($service->formatPhone('+62 812-3456-7890'))->toBe('6281234567890');
    expect($service->formatPhone('6281234567890'))->toBe('6281234567890');
    expect($service->formatPhone('81234567890'))->toBe('6281234567890');
    expect($service->toChatId('081234567890'))->toBe('6281234567890@c.us');
    expect($service->formatPhone(''))->toBe('');
});

test('waha service generates valid direct wa.me link with encoded message', function () {
    $service = new WahaService();
    $link = $service->generateWaMeLink('081234567890', "Halo Kak!\nIni pesan test.");

    expect($link)->toContain('https://wa.me/6281234567890?text=Halo%20Kak%21%0AIni%20pesan%20test.');
});

test('pipeline page renders successfully and displays deal cards', function () {
    $campaign = Campaign::create([
        'name' => 'Torch Urban Backpack Campaign',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'Traveler Budi',
        'rate_card' => 5000000,
    ]);

    $campaignKol = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'contacted',
        'agreed_rate' => 4500000,
    ]);

    $response = $this->get(route('campaigns.pipeline'));
    $response->assertSuccessful();
    $response->assertSee('Deal Pipeline');
    $response->assertSee('Traveler Budi');

    // Test livewire component reactivity
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->assertSee('Traveler Budi')
        ->call('updateDealStatus', $campaignKol->id, 'deal_agreed')
        ->assertHasNoErrors();

    expect($campaignKol->fresh()->deal_status)->toBe('deal_agreed');
});

test('kol show page allows assigning to active campaign', function () {
    $campaign = Campaign::create([
        'name' => 'Torch Monsoon Series Launch',
        'status' => 'active',
        'budget' => 15000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'Rina Explorer',
        'rate_card' => 7500000,
    ]);

    Livewire::test(Show::class, ['kolId' => $kol->id])
        ->assertSee('Tugaskan ke Campaign')
        ->set('assignCampaignId', $campaign->id)
        ->set('assignDealStatus', 'negotiating')
        ->set('assignAgreedRate', '7.000.000')
        ->call('assignToCampaign')
        ->assertHasNoErrors();

    $deal = CampaignKol::where('campaign_id', $campaign->id)->where('kol_id', $kol->id)->first();
    expect($deal)->not->toBeNull();
    expect($deal->deal_status)->toBe('negotiating');
    expect((float) $deal->agreed_rate)->toBe(7000000.0);
});

test('kol index page allows assigning to active campaign from three dots dropdown modal', function () {
    $campaign = Campaign::create([
        'name' => 'Torch Pack 2026',
        'status' => 'active',
        'budget' => 25000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'Adit Backpacker',
        'rate_card' => 4000000,
    ]);

    Livewire::test(\App\Livewire\Kols\Index::class)
        ->assertSee('Tambah ke Campaign')
        ->call('openAssignCampaignModal', $kol->id)
        ->assertSet('showAssignCampaignModal', true)
        ->assertSet('assignKolId', $kol->id)
        ->set('assignCampaignId', $campaign->id)
        ->set('assignDealStatus', 'deal_agreed')
        ->set('assignAgreedRate', '3.500.000')
        ->call('assignToCampaign')
        ->assertHasNoErrors();

    $deal = CampaignKol::where('campaign_id', $campaign->id)->where('kol_id', $kol->id)->first();
    expect($deal)->not->toBeNull();
    expect($deal->deal_status)->toBe('deal_agreed');
    expect((float) $deal->agreed_rate)->toBe(3500000.0);
});

test('kol index and show pages exclude already assigned campaigns and prevent duplicate assignment', function () {
    $campaignA = Campaign::create([
        'name' => 'Campaign Alpha',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $this->user->id,
    ]);

    $campaignB = Campaign::create([
        'name' => 'Campaign Beta',
        'status' => 'active',
        'budget' => 15000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'KOL Multi Campaign',
        'rate_card' => 5000000,
    ]);

    // Already assign to Campaign Alpha
    CampaignKol::create([
        'campaign_id' => $campaignA->id,
        'kol_id' => $kol->id,
        'deal_status' => 'contacted',
        'agreed_rate' => 5000000,
    ]);

    // Test in Index
    Livewire::test(\App\Livewire\Kols\Index::class)
        ->call('openAssignCampaignModal', $kol->id)
        ->assertViewHas('availableCampaigns', function ($camps) use ($campaignA, $campaignB) {
            return $camps->contains('id', $campaignB->id) && !$camps->contains('id', $campaignA->id);
        })
        ->set('assignCampaignId', $campaignA->id)
        ->call('assignToCampaign');

    // Count should still be 1 for Campaign Alpha
    expect(CampaignKol::where('campaign_id', $campaignA->id)->where('kol_id', $kol->id)->count())->toBe(1);

    // Test in Show
    Livewire::test(Show::class, ['kolId' => $kol->id])
        ->assertViewHas('availableCampaigns', function ($camps) use ($campaignA, $campaignB) {
            return $camps->contains('id', $campaignB->id) && !$camps->contains('id', $campaignA->id);
        })
        ->set('assignCampaignId', $campaignA->id)
        ->call('assignToCampaign');

    expect(CampaignKol::where('campaign_id', $campaignA->id)->where('kol_id', $kol->id)->count())->toBe(1);
});

test('broadcast page renders and sends sow message via waha api simulation', function () {
    AppSetting::set('waha_api_url', 'http://localhost:3000');
    AppSetting::set('waha_session', 'torch_session');

    Http::fake([
        'http://localhost:3000/api/sendText' => Http::response(['id' => 'msg_123', 'status' => 'sent'], 200),
    ]);

    $campaign = Campaign::create([
        'name' => 'Torch City Pack Launch',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $this->user->id,
    ]);

    $kol = Kol::create([
        'name' => 'Dimas Adventurer',
        'phone' => '081298765432',
        'rate_card' => 3000000,
    ]);

    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 3000000,
    ]);

    $response = $this->get(route('campaigns.broadcast', ['campaign' => $campaign->id]));
    $response->assertSuccessful();
    $response->assertSee('SoW & WA Broadcast');
    $response->assertSee('Dimas Adventurer');

    Livewire::test(Broadcast::class, ['campaignId' => $campaign->id])
        ->assertSee('Dimas Adventurer')
        ->call('sendSingle', $deal->id)
        ->assertHasNoErrors();

    $deal->refresh();
    expect($deal->sow_sent_at)->not->toBeNull();
    expect($deal->sow_content)->toContain('Torch City Pack Launch');
    expect($deal->sow_content)->toContain('Dimas Adventurer');
});
