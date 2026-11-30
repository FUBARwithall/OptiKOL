<?php

use App\Livewire\Campaigns\Index as CampaignsIndex;
use App\Livewire\Campaigns\Pipeline;
use App\Livewire\Portal\Submissions;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\User;
use App\Models\VideoSubmission;
use Livewire\Livewire;

test('completed campaign cannot be edited or deleted and only admin can unlock its status', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $specialist = User::factory()->create(['role' => 'kol_specialist']);

    $campaign = Campaign::create([
        'name' => 'Locked Torch Campaign',
        'status' => 'completed',
        'budget' => 10000000,
        'created_by' => $specialist->id,
    ]);

    // Specialist cannot edit, delete, unlock via updateStatus, or reopen
    $this->actingAs($specialist);

    Livewire::test(CampaignsIndex::class)
        ->call('openEditModal', $campaign->id)
        ->assertSet('showModal', false)
        ->set('campaignId', $campaign->id)
        ->set('name', 'Tampered Name')
        ->set('budget', 999999)
        ->set('status', 'completed')
        ->call('save')
        ->call('confirmDelete', $campaign->id)
        ->assertSet('showDeleteModal', false)
        ->call('updateStatus', $campaign->id, 'active')
        ->call('reopenCampaign', $campaign->id);

    $campaign->refresh();
    expect($campaign->name)->toBe('Locked Torch Campaign');
    expect((float) $campaign->budget)->toBe(10000000.0);
    expect($campaign->status)->toBe('completed');

    // Admin also cannot casually flip inline updateStatus, must use explicit reopenCampaign
    $this->actingAs($admin);

    Livewire::test(CampaignsIndex::class)
        ->call('updateStatus', $campaign->id, 'active');

    expect($campaign->fresh()->status)->toBe('completed');

    Livewire::test(CampaignsIndex::class)
        ->call('reopenCampaign', $campaign->id);

    expect($campaign->fresh()->status)->toBe('active');
});

test('pipeline and kol portal block mutations on completed campaigns', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kolUser = User::factory()->create(['role' => 'kol', 'email' => 'locked@gmail.com']);
    $kol = Kol::create([
        'user_id' => $kolUser->id,
        'name' => 'Locked KOL',
        'email' => $kolUser->email,
        'rate_card' => 1500000,
    ]);

    $campaign = Campaign::create([
        'name' => 'Completed Pipeline Campaign',
        'status' => 'completed',
        'budget' => 15000000,
        'created_by' => $specialist->id,
    ]);

    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 1500000,
    ]);

    // Pipeline mutations blocked
    $this->actingAs($specialist);

    Livewire::test(Pipeline::class, ['campaignId' => $campaign->id])
        ->assertSee('Terkunci (Campaign Selesai')
        ->call('openRecommendationModal')
        ->assertSet('showRecommendationModal', false)
        ->call('updateDealStatus', $deal->id, 'contacted')
        ->call('openEditDeal', $deal->id)
        ->assertSet('showEditModal', false)
        ->call('removeDeal', $deal->id);

    $deal->refresh();
    expect($deal->deal_status)->toBe('awaiting_draft');
    expect((float) $deal->agreed_rate)->toBe(1500000.0);

    // KOL Portal new draft submission blocked
    $this->actingAs($kolUser);

    Livewire::test(Submissions::class)
        ->set('submitCampaignKolId', $deal->id)
        ->set('submitSubmissionType', 'draft')
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/blocked-draft')
        ->call('saveSubmission');

    expect(VideoSubmission::where('campaign_kol_id', $deal->id)->count())->toBe(0);
});
