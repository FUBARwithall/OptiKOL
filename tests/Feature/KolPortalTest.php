<?php

use App\Livewire\Portal\Deliverables;
use App\Livewire\Portal\Profile;
use App\Livewire\Portal\Revisions;
use App\Livewire\Portal\Submissions;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Content;
use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\Product;
use App\Models\User;
use App\Models\VideoReview;
use App\Models\VideoSubmission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('role middleware blocks kol from internal ops routes and blocks ops from kol portal routes', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kolUser = User::factory()->create(['role' => 'kol']);

    // KOL cannot access internal ops routes
    $this->actingAs($kolUser)->get(route('kols.index'))->assertForbidden();
    $this->actingAs($kolUser)->get(route('campaigns.index'))->assertForbidden();
    $this->actingAs($kolUser)->get(route('settings.index'))->assertForbidden();

    // KOL can access portal routes
    $this->actingAs($kolUser)->get(route('portal.deliverables'))->assertOk();
    $this->actingAs($kolUser)->get(route('portal.submissions'))->assertOk();
    $this->actingAs($kolUser)->get(route('portal.revisions'))->assertOk();
    $this->actingAs($kolUser)->get(route('portal.profile'))->assertOk();

    // Admin & KOL Specialist can access internal ops, blocked from KOL portal
    $this->actingAs($admin)->get(route('kols.index'))->assertOk();
    $this->actingAs($admin)->get(route('settings.index'))->assertOk();
    $this->actingAs($specialist)->get(route('campaigns.index'))->assertOk();
    $this->actingAs($specialist)->get(route('settings.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('portal.deliverables'))->assertForbidden();
    $this->actingAs($specialist)->get(route('portal.submissions'))->assertForbidden();
    $this->actingAs($specialist)->get(route('portal.profile'))->assertForbidden();
});

test('dashboard displays kol portal overview and action items for kol role and ops overview for specialist', function () {
    $kolUser = User::factory()->create(['role' => 'kol', 'name' => 'Budi Kreator']);
    $kol = Kol::create([
        'user_id' => $kolUser->id,
        'name' => 'Budi Kreator',
        'email' => $kolUser->email,
        'rate_card' => 1500000,
    ]);

    $reviewer = User::factory()->create(['role' => 'kol_specialist']);
    $campaign = Campaign::create([
        'name' => 'Torch Kashiwa Launch',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $reviewer->id,
    ]);

    CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 1500000,
    ]);

    $this->actingAs($kolUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Creator Portal')
        ->assertSee('Budi Kreator')
        ->assertSee('Action Items')
        ->assertSee('Torch Kashiwa Launch: Menunggu draf video pertama Anda')
        ->assertSee('Lengkapi nomor WhatsApp & alamat pengiriman produk')
        ->assertDontSee('Benchmark Evaluasi Biaya');

    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $this->actingAs($specialist)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Influencer Ops')
        ->assertSee('Benchmark Evaluasi Biaya');
});

test('kol portal deliverables, submissions, and revisions are strictly scoped to logged-in kol', function () {
    $reviewer = User::factory()->create(['role' => 'kol_specialist', 'name' => 'Hadi PIC']);

    $kolUserA = User::factory()->create(['role' => 'kol', 'email' => 'kola@example.com']);
    $kolA = Kol::create([
        'user_id' => $kolUserA->id,
        'name' => 'Kreator Alpha',
        'email' => 'kola@example.com',
        'rate_card' => 2000000,
    ]);

    $kolUserB = User::factory()->create(['role' => 'kol', 'email' => 'kolb@example.com']);
    $kolB = Kol::create([
        'user_id' => $kolUserB->id,
        'name' => 'Kreator Beta',
        'email' => 'kolb@example.com',
        'rate_card' => 2000000,
    ]);

    $product = Product::create([
        'name' => 'Torch Kashiwa 30L',
        'category' => 'Backpack',
        'sku' => 'TRC-KSH-30',
        'price' => 450000,
        'description' => 'Tas travel waterproof cabin size.',
        'is_active' => true,
    ]);

    $campaign = Campaign::create([
        'name' => 'Torch Portal Test Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'objective' => 'Tingkatkan awareness tas cabin waterproof.',
        'sow' => 'Buat video unboxing 60 detik.',
        'created_by' => $reviewer->id,
    ]);
    $campaign->products()->attach($product->id);

    $dealA = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolA->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 2000000,
        'sow_content' => 'Highlight fitur waterproof.',
    ]);

    $dealB = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolB->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 2000000,
    ]);

    $subB = VideoSubmission::create([
        'campaign_kol_id' => $dealB->id,
        'submitted_by' => $kolUserB->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/beta-secret',
        'version' => 1,
        'status' => 'revision_requested',
    ]);

    VideoReview::create([
        'video_submission_id' => $subB->id,
        'reviewer_id' => $reviewer->id,
        'timestamp_marker' => '00:12',
        'feedback_type' => 'fix',
        'notes' => 'Catatan rahasia milik Beta',
        'is_resolved' => false,
    ]);

    $this->actingAs($kolUserA);

    // 1. Deliverables shows Campaign, payout summary, products, and SoW for A
    Livewire::test(Deliverables::class)
        ->assertSee('Torch Portal Test Campaign')
        ->assertSee('Rp 2.000.000')
        ->call('openSowModal', $dealA->id)
        ->assertSet('showSowModal', true)
        ->assertSee('Highlight fitur waterproof.')
        ->assertSee('Torch Kashiwa 30L')
        ->assertSee('Tas travel waterproof cabin size.');

    // 2. Submissions: A submits draft v1, and cannot see B's submission
    Livewire::test(Submissions::class)
        ->assertDontSee('beta-secret')
        ->call('openSubmitModal', $dealA->id)
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/alpha-v1')
        ->set('submitCaptionDraft', 'Caption test Alpha')
        ->call('saveSubmission')
        ->assertHasNoErrors();

    $subA = VideoSubmission::where('campaign_kol_id', $dealA->id)->first();
    expect($subA)->not->toBeNull();
    expect($subA->version)->toBe(1);
    expect($subA->status)->toBe('pending_review');

    // 3. Revisions: A does not see Beta's review note, only A's own reviews
    VideoReview::create([
        'video_submission_id' => $subA->id,
        'reviewer_id' => $reviewer->id,
        'timestamp_marker' => '00:05',
        'feedback_type' => 'visual',
        'notes' => 'Perjelas logo Torch di detik 5',
        'is_resolved' => false,
    ]);

    Livewire::test(Revisions::class)
        ->assertSee('Perjelas logo Torch di detik 5')
        ->assertDontSee('Catatan rahasia milik Beta');
});

test('kol can update self-service profile and password while preserving agreed deal rates', function () {
    $creator = User::factory()->create([
        'role' => 'kol',
        'name' => 'Siti Traveler',
        'email' => 'siti@gmail.com',
        'password' => Hash::make('old-password'),
    ]);

    $kol = Kol::create([
        'user_id' => $creator->id,
        'name' => 'Siti Traveler',
        'email' => 'siti@gmail.com',
        'follower_count' => 60000,
        'rate_card' => 1000000,
    ]);

    $kolSocial = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => '@sititravel',
        'profile_url' => 'https://www.tiktok.com/@sititravel',
        'follower_count' => 60000,
        'avg_views' => 100000,
        'median_views' => 80000,
        'engagement_rate' => 4.25,
    ]);

    // Refresh CPM after social creation
    $kol->save();

    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $campaign = Campaign::create([
        'name' => 'Existing Agreed Campaign',
        'status' => 'active',
        'budget' => 5000000,
        'created_by' => $specialist->id,
    ]);

    $existingDeal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 1000000,
    ]);

    $this->actingAs($creator);

    Livewire::test(Profile::class)
        ->assertSee('@sititravel')
        ->set('real_name', 'Siti Rahma')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Dago Atas No. 12, Bandung')
        ->set('rate_card', '2000000')
        ->call('updateProfile')
        ->assertHasNoErrors();

    $kol->refresh();
    $existingDeal->refresh();

    expect($kol->real_name)->toBe('Siti Rahma');
    expect($kol->phone)->toBe('081234567890');
    expect($kol->address)->toBe('Jl. Dago Atas No. 12, Bandung');
    expect((float) $kol->rate_card)->toBe(2000000.0);
    expect((float) $kol->cpm_calculated)->toBe(20000.0);
    expect($kol->cpm_status)->toBe('ok');
    expect((float) $existingDeal->agreed_rate)->toBe(1000000.0);

    // Per-platform rate card update & CPM recalculation
    Livewire::test(Profile::class)
        ->set("platformRateCards.{$kolSocial->id}", '1500000')
        ->call('savePlatformRateCard', $kolSocial->id)
        ->assertHasNoErrors();

    $kolSocial->refresh();
    expect((float) $kolSocial->rate_card)->toBe(1500000.0);
    expect((float) $kolSocial->cpm_calculated)->toBe(15000.0);
    expect((float) $kolSocial->median_cpm_calculated)->toBe(18750.0);
    expect($kolSocial->cpm_status)->toBe('bagus');

    // Password change validation & update
    Livewire::test(Profile::class)
        ->set('current_password', 'wrong-password')
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    Livewire::test(Profile::class)
        ->set('current_password', 'old-password')
        ->set('password', 'new-password-123')
        ->set('password_confirmation', 'new-password-123')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('new-password-123', $creator->fresh()->password))->toBeTrue();
});

test('kol can submit live post link on approved draft to trigger h+7 tracking and cannot publish other kol submissions', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);

    $userA = User::factory()->create(['role' => 'kol', 'email' => 'a@gmail.com']);
    $kolA = Kol::create(['user_id' => $userA->id, 'name' => 'KOL A', 'email' => $userA->email, 'rate_card' => 1000000]);
    KolSocial::create([
        'kol_id' => $kolA->id,
        'platform' => 'instagram',
        'username' => '@kola',
        'profile_url' => 'https://instagram.com/kola',
        'avg_views' => 50000,
    ]);

    $userB = User::factory()->create(['role' => 'kol', 'email' => 'b@gmail.com']);
    $kolB = Kol::create(['user_id' => $userB->id, 'name' => 'KOL B', 'email' => $userB->email, 'rate_card' => 1000000]);

    $campaign = Campaign::create([
        'name' => 'Torch Live Post Test',
        'status' => 'active',
        'budget' => 5000000,
        'created_by' => $specialist->id,
    ]);

    $dealA = CampaignKol::create(['campaign_id' => $campaign->id, 'kol_id' => $kolA->id, 'deal_status' => 'awaiting_draft']);
    $dealB = CampaignKol::create(['campaign_id' => $campaign->id, 'kol_id' => $kolB->id, 'deal_status' => 'awaiting_draft']);

    $pendingSubA = VideoSubmission::create([
        'campaign_kol_id' => $dealA->id,
        'submitted_by' => $userA->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/pending-a',
        'version' => 1,
        'status' => 'pending_review',
    ]);

    $approvedSubA = VideoSubmission::create([
        'campaign_kol_id' => $dealA->id,
        'submitted_by' => $userA->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/approved-a',
        'version' => 2,
        'status' => 'approved',
    ]);

    $approvedSubB = VideoSubmission::create([
        'campaign_kol_id' => $dealB->id,
        'submitted_by' => $userB->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/approved-b',
        'version' => 1,
        'status' => 'approved',
    ]);

    $this->actingAs($userA);

    // Cannot open publish modal for pending draft
    Livewire::test(Submissions::class)
        ->call('openPublishModal', $pendingSubA->id)
        ->assertSet('showPublishModal', false);

    // Cannot open publish modal for another KOL's submission
    expect(fn () => Livewire::test(Submissions::class)->call('openPublishModal', $approvedSubB->id))
        ->toThrow(ModelNotFoundException::class);

    // Can publish own approved draft
    Livewire::test(Submissions::class)
        ->call('openPublishModal', $approvedSubA->id)
        ->assertSet('showPublishModal', true)
        ->assertSet('publishPlatform', 'instagram')
        ->set('publishLiveUrl', 'https://www.instagram.com/reel/torch123')
        ->set('publishDate', '2026-11-20')
        ->call('confirmPublish')
        ->assertHasNoErrors()
        ->assertSet('showPublishModal', false);

    $approvedSubA->refresh();
    expect($approvedSubA->status)->toBe('published');
    expect($approvedSubA->live_content_url)->toBe('https://www.instagram.com/reel/torch123');

    $content = Content::where('video_submission_id', $approvedSubA->id)->first();
    expect($content)->not->toBeNull();
    expect($content->platform)->toBe('instagram');
    expect($content->content_url)->toBe('https://www.instagram.com/reel/torch123');
    expect($content->published_at->toDateString())->toBe('2026-11-20');
    expect($content->scrape_due_at->toDateString())->toBe('2026-11-27');
    expect($content->scrape_status)->toBe('pending');
    expect(Content::count())->toBe(1);
});

test('kol portal handles unlinked kol user gracefully without errors', function () {
    $unlinkedKol = User::factory()->create([
        'role' => 'kol',
        'email' => 'unlinked@example.com',
        'password' => Hash::make('secret123'),
    ]);

    $this->actingAs($unlinkedKol);

    Livewire::test(Deliverables::class)->assertSee('Profil Kreator Belum Ditautkan');
    Livewire::test(Submissions::class)->assertSee('Profil Kreator Belum Ditautkan');
    Livewire::test(Revisions::class)->assertSee('Profil Kreator Belum Ditautkan');

    // Profile shows unlinked notice, but password update still works
    Livewire::test(Profile::class)
        ->assertSee('Profil Kreator Belum Ditautkan')
        ->set('current_password', 'secret123')
        ->set('password', 'updated12345')
        ->set('password_confirmation', 'updated12345')
        ->call('updatePassword')
        ->assertHasNoErrors();

    expect(Hash::check('updated12345', $unlinkedKol->fresh()->password))->toBeTrue();
});

test('kol login ignores ops intended url and redirects safely to dashboard', function () {
    $kolUser = User::factory()->create([
        'role' => 'kol',
        'email' => 'tirza.test@gmail.com',
        'password' => Hash::make('password123'),
    ]);

    // Simulate previous session intending to visit /campaigns while unauthenticated
    $this->get(route('campaigns.index'))->assertRedirect(route('login'));

    Livewire::test('pages.auth.login')
        ->set('form.email', 'tirza.test@gmail.com')
        ->set('form.password', 'password123')
        ->call('login')
        ->assertRedirect(route('dashboard', absolute: false));
});


test('kol can update login email in portal profile while master kol name stays unchanged', function () {
    $kolUser = User::factory()->create([
        'role' => 'kol',
        'name' => 'Creator Portal',
        'email' => 'lama@mgmail.com',
    ]);
    $otherUser = User::factory()->create([
        'role' => 'kol',
        'email' => 'dipakai@gmail.com',
    ]);
    $kol = Kol::create([
        'user_id' => $kolUser->id,
        'name' => 'Master Name',
        'email' => 'lama@mgmail.com',
        'rate_card' => 1500000,
    ]);

    $this->actingAs($kolUser);

    // Reject duplicate email
    Livewire::test(Profile::class)
        ->set('email', $otherUser->email)
        ->call('updateProfile')
        ->assertHasErrors(['email']);

    // Update to valid new email
    Livewire::test(Profile::class)
        ->set('email', 'baru@gmail.com')
        ->set('real_name', 'Nama Penerima Baru')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($kolUser->fresh()->email)->toBe('baru@gmail.com')
        ->and($kol->fresh()->email)->toBe('baru@gmail.com')
        ->and($kol->fresh()->real_name)->toBe('Nama Penerima Baru')
        ->and($kol->fresh()->name)->toBe('Master Name');
});
