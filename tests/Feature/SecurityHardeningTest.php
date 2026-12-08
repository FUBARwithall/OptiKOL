<?php

use App\Livewire\Kols\Approvals;
use App\Livewire\Portal\Submissions;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\User;
use App\Models\VideoSubmission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

test('non-admin users cannot execute admin-only Livewire actions on Approvals or Settings', function () {
    $specialist = User::factory()->create([
        'role' => 'kol_specialist',
        'approval_status' => 'approved',
    ]);
    $pendingUser = User::factory()->create([
        'role' => 'kol',
        'approval_status' => 'pending',
    ]);

    $this->actingAs($specialist);

    Livewire::test(Approvals::class)
        ->set('approvingUserId', $pendingUser->id)
        ->set('approveRole', 'admin')
        ->call('confirmApprove')
        ->assertForbidden();

    expect($pendingUser->fresh()->approval_status)->toBe('pending');
    expect($pendingUser->fresh()->role)->toBe('kol');

    Livewire::test(SettingsIndex::class)
        ->assertForbidden();
});

test('unapproved or rejected users are blocked from dashboard and profile even if authenticated', function () {
    $rejectedUser = User::factory()->create([
        'role' => 'kol_specialist',
        'approval_status' => 'rejected',
    ]);

    $this->actingAs($rejectedUser)
        ->get(route('dashboard'))
        ->assertForbidden();

    $this->actingAs($rejectedUser)
        ->get(route('profile'))
        ->assertForbidden();
});

test('portal submissions enforces http/https url schemes and blocks cross-kol deal submission', function () {
    $admin = User::factory()->create(['role' => 'admin', 'approval_status' => 'approved']);
    $kolUserA = User::factory()->create(['role' => 'kol', 'approval_status' => 'approved']);
    $kolUserB = User::factory()->create(['role' => 'kol', 'approval_status' => 'approved']);

    $kolA = Kol::create(['user_id' => $kolUserA->id, 'name' => 'KOL A', 'rate_card' => 1000000, 'is_active' => true]);
    $kolB = Kol::create(['user_id' => $kolUserB->id, 'name' => 'KOL B', 'rate_card' => 1000000, 'is_active' => true]);

    $campaign = Campaign::create([
        'name' => 'Security Campaign',
        'status' => 'active',
        'budget' => 5000000,
        'created_by' => $admin->id,
    ]);

    $dealA = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolA->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 1000000,
    ]);
    $dealB = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolB->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 1000000,
    ]);

    $this->actingAs($kolUserA);

    // Reject non-HTTP scheme
    Livewire::test(Submissions::class)
        ->set('submitCampaignKolId', $dealA->id)
        ->set('submitSubmissionType', 'draft')
        ->set('submitVideoUrl', 'ftp://example.com/video.mp4')
        ->call('saveSubmission')
        ->assertHasErrors(['submitVideoUrl']);

    // Reject cross-KOL deal submission (IDOR)
    expect(fn () => Livewire::test(Submissions::class)
        ->set('submitCampaignKolId', $dealB->id)
        ->set('submitSubmissionType', 'draft')
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/abc123/view')
        ->call('saveSubmission')
    )->toThrow(ModelNotFoundException::class);

    expect(VideoSubmission::where('campaign_kol_id', $dealB->id)->count())->toBe(0);
});

test('custom toast component uses x-text rather than x-html to prevent DOM XSS', function () {
    $blade = file_get_contents(resource_path('views/components/custom-toast.blade.php'));

    expect($blade)->not->toContain('x-html=')
        ->and($blade)->toContain('x-text=');
});
