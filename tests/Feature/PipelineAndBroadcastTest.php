<?php

use App\Livewire\Campaigns\Broadcast;
use App\Livewire\Campaigns\Pipeline;
use App\Livewire\Kols\Show;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\User;
use App\Services\KolChatService;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'admin',
    ]);
    $this->actingAs($this->user);
});

test('kol chat service correctly normalizes indonesian phone numbers', function () {
    $service = new KolChatService();

    expect($service->formatPhone('081234567890'))->toBe('6281234567890');
    expect($service->formatPhone('+62 812-3456-7890'))->toBe('6281234567890');
    expect($service->formatPhone('6281234567890'))->toBe('6281234567890');
    expect($service->formatPhone('81234567890'))->toBe('6281234567890');
    expect($service->formatPhone(''))->toBe('');
});

test('kol chat service generates valid direct wa.me link with encoded message', function () {
    $service = new KolChatService();
    $link = $service->whatsappUrl('081234567890', "Halo Kak!\nIni pesan test.");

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

test('broadcast page renders and delivers sow via internal chat and wa web markAsSent', function () {
    $campaign = Campaign::create([
        'name' => 'City Pack Launch',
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
    $response->assertSee('SoW & Broadcast');
    $response->assertSee('Dimas Adventurer');
    $response->assertSee('https://wa.me/6281298765432?text=', false);

    Livewire::test(Broadcast::class, ['campaignId' => $campaign->id])
        ->assertSee('Dimas Adventurer')
        ->call('markAsSent', $deal->id)
        ->assertHasNoErrors();

    $deal->refresh();
    expect($deal->sow_sent_at)->not->toBeNull();
    expect($deal->sow_content)->toContain('City Pack Launch');
    expect($deal->sow_content)->toContain('Dimas Adventurer');
});


test('pipeline uses non-linear stage navigation and requires confirmation for crucial stages', function () {
    expect(Pipeline::STAGE_NAVIGATION['awaiting_draft']['next'])->toBe('completed')
        ->and(Pipeline::STAGE_NAVIGATION['revision_requested']['next'])->toBe('completed')
        ->and(Pipeline::STAGE_NAVIGATION['completed']['next'])->toBeNull()
        ->and(Pipeline::STAGE_NAVIGATION['rejected']['prev'])->toBeNull()
        ->and(Pipeline::STAGE_NAVIGATION['rejected']['next'])->toBeNull();

    $campaign = Campaign::create([
        'name' => 'Non-Linear Pipeline Test',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $this->user->id,
    ]);
    $kol = Kol::create(['name' => 'Kiki Creator', 'rate_card' => 2500000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'contacted',
        'agreed_rate' => 2500000,
    ]);

    // Routine transition (contacted -> negotiating) moves immediately without modal
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('requestTransition', $deal->id, 'negotiating')
        ->assertSet('showTransitionModal', false);

    expect($deal->fresh()->deal_status)->toBe('negotiating');

    // Crucial transition (negotiating -> deal_agreed) opens confirmation modal first
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('requestTransition', $deal->id, 'deal_agreed')
        ->assertSet('showTransitionModal', true)
        ->assertSet('transitionTargetStatus', 'deal_agreed')
        ->call('confirmTransition')
        ->assertSet('showTransitionModal', false);

    expect($deal->fresh()->deal_status)->toBe('deal_agreed');
});

test('video submission lifecycle syncs deal status between awaiting_draft, revision_requested, and completed', function () {
    $campaign = Campaign::create([
        'name' => 'Sync Lifecycle Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $this->user->id,
    ]);
    $kol = Kol::create(['name' => 'Sync KOL', 'rate_card' => 2000000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 2000000,
    ]);
    $task = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'budget' => 2000000,
        'status' => 'pending_draft',
    ]);

    $taskService = app(\App\Services\CampaignTaskService::class);

    $sub1 = \App\Models\VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task->id,
        'submitted_by' => $this->user->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/v1/view',
        'version' => 1,
        'status' => 'revision_requested',
    ]);
    $taskService->syncTaskStatusFromSubmission($sub1);
    expect($deal->fresh()->deal_status)->toBe('revision_requested');

    // Re-submission moves deal back to awaiting_draft
    $sub2 = \App\Models\VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task->id,
        'submitted_by' => $this->user->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/v2/view',
        'version' => 2,
        'status' => 'pending_review',
    ]);
    $taskService->syncTaskStatusFromSubmission($sub2);
    expect($deal->fresh()->deal_status)->toBe('awaiting_draft');

    // Approving all active tasks advances deal to completed
    $sub2->update(['status' => 'approved']);
    $taskService->syncTaskStatusFromSubmission($sub2);
    expect($deal->fresh()->deal_status)->toBe('completed');
});


test('pipeline recommendation modal excludes rejected deals from filterBudgetCap', function () {
    $campaign = Campaign::create([
        'name' => 'Budget Cap Test Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $this->user->id,
    ]);
    $kolAgreed = Kol::create(['name' => 'Agreed KOL', 'rate_card' => 3000000]);
    $kolRejected = Kol::create(['name' => 'Rejected KOL', 'rate_card' => 6000000]);

    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolAgreed->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 3000000,
    ]);
    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolRejected->id,
        'deal_status' => 'rejected',
        'agreed_rate' => 6000000,
    ]);

    // 10.000.000 - 3.000.000 (agreed only, rejected excluded) = 7.000.000
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('openRecommendationModal')
        ->assertSet('filterBudgetCap', '7.000.000');
});

test('pipeline saveDeal blocks lowering agreed_rate below active tasks budget and ensures default task', function () {
    $campaign = Campaign::create([
        'name' => 'Edit Guard Campaign',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $this->user->id,
    ]);
    $kol = Kol::create(['name' => 'Guard KOL', 'rate_card' => 5000000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'negotiating',
        'agreed_rate' => 5000000,
    ]);

    // Advancing to deal_agreed via saveDeal should auto-create default task
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('openEditDeal', $deal->id)
        ->set('editDealStatus', 'deal_agreed')
        ->set('editAgreedRate', '5.000.000')
        ->call('saveDeal')
        ->assertHasNoErrors();

    $deal->refresh();
    expect($deal->deal_status)->toBe('deal_agreed')
        ->and($deal->tasks()->count())->toBe(1);

    // Lowering agreed_rate below existing active task budget (5.000.000) must fail validation
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('openEditDeal', $deal->id)
        ->set('editDealStatus', 'deal_agreed')
        ->set('editAgreedRate', '3.000.000')
        ->call('saveDeal')
        ->assertHasErrors(['editAgreedRate']);

    expect((float) $deal->fresh()->agreed_rate)->toBe(5000000.0);
});

test('pipeline renders campaignId query param on broadcast links and campaign badge when viewing all campaigns', function () {
    $campaign = Campaign::create([
        'name' => 'Badge & Link Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $this->user->id,
    ]);
    $kol = Kol::create(['name' => 'Badge KOL', 'rate_card' => 2000000]);
    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 2000000,
    ]);

    // Viewing all campaigns shows campaign badge on card
    Livewire::test(Pipeline::class)
        ->assertSee('Badge &amp; Link Campaign', false)
        ->assertSee('campaignId=' . $campaign->id, false);

    // Filtering by campaign passes campaignId in header broadcast link
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->assertSee('campaignId=' . $campaign->id, false)
        ->assertDontSee('?campaign=' . $campaign->id, false);
});


test('pipeline displays revision_requested inside Produksi & Review with badge and isolates rejected deals behind toggle', function () {
    $campaign = Campaign::create([
        'name' => 'Linear Kanban Campaign',
        'status' => 'active',
        'budget' => 15000000,
        'created_by' => $this->user->id,
    ]);
    $kolRev = Kol::create(['name' => 'Revisi KOL', 'rate_card' => 2000000]);
    $kolRej = Kol::create(['name' => 'Ditolak KOL', 'rate_card' => 2000000]);

    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolRev->id,
        'deal_status' => 'revision_requested',
        'agreed_rate' => 2000000,
    ]);
    $rejectedDeal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolRej->id,
        'deal_status' => 'rejected',
        'agreed_rate' => 2000000,
    ]);

    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->assertSee('Produksi &amp; Review', false)
        ->assertSee('Revisi KOL')
        ->assertSee('Perlu Revisi Draft')
        ->assertSee('Ditolak (1)')
        ->assertSee('Ditolak KOL')
        ->assertViewHas('columns', fn($columns) => ! $columns['awaiting_draft']->contains('id', $rejectedDeal->id)
            && ! collect($columns)->flatten(1)->contains('id', $rejectedDeal->id))
        ->call('restoreDeal', $rejectedDeal->id)
        ->assertHasNoErrors();

    expect($rejectedDeal->fresh()->deal_status)->toBe('negotiating');
});


test('pipeline enforces stage transition guards for deal_agreed, awaiting_draft, and completed', function () {
    $campaign = Campaign::create([
        'name' => 'Transition Guard Campaign',
        'status' => 'active',
        'budget' => 20000000,
        'created_by' => $this->user->id,
    ]);
    $kol = Kol::create(['name' => 'Guard Flow KOL', 'rate_card' => 4000000]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'negotiating',
        'agreed_rate' => null,
    ]);

    // 1. Cannot move to deal_agreed without agreed_rate > 0
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('requestTransition', $deal->id, 'deal_agreed')
        ->assertSet('showTransitionModal', false);
    expect($deal->fresh()->deal_status)->toBe('negotiating');

    // Set rate and move to deal_agreed (auto-creates default unconfigured task)
    $deal->update(['agreed_rate' => 4000000]);
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('updateDealStatus', $deal->id, 'deal_agreed');
    expect($deal->fresh()->deal_status)->toBe('deal_agreed');

    // 2. Cannot move to awaiting_draft while task is untouched default and SoW not sent
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('updateDealStatus', $deal->id, 'awaiting_draft');
    expect($deal->fresh()->deal_status)->toBe('deal_agreed');

    // Configure task brief but still no SoW -> still blocked
    $task = $deal->tasks()->first();
    $task->update(['brief_notes' => 'Unboxing di luar ruangan']);
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('updateDealStatus', $deal->id, 'awaiting_draft');
    expect($deal->fresh()->deal_status)->toBe('deal_agreed');

    // Send SoW -> now allowed into awaiting_draft
    $deal->update(['sow_sent_at' => now()]);
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('updateDealStatus', $deal->id, 'awaiting_draft');
    expect($deal->fresh()->deal_status)->toBe('awaiting_draft');

    // 3. Cannot mark completed while task has no approved/published submission
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('requestTransition', $deal->id, 'completed')
        ->assertSet('showTransitionModal', false);
    expect($deal->fresh()->deal_status)->toBe('awaiting_draft');

    // Once task is published, transition to completed is allowed
    $task->update(['status' => 'published']);
    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->call('requestTransition', $deal->id, 'completed')
        ->assertSet('showTransitionModal', true)
        ->call('confirmTransition');
    expect($deal->fresh()->deal_status)->toBe('completed');
});