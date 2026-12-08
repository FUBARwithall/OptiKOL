<?php

use App\Livewire\Components\ScraperToast;
use App\Livewire\Kols\Approvals;
use App\Livewire\Portal\Submissions;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\KolSocialContent;
use App\Models\ScrapeRun;
use App\Models\User;
use App\Models\VideoSubmission;
use App\Services\Scraper\ContentScraperService;
use App\Services\Scraper\ProfileScraperService;
use App\Services\Scraper\ScrapeDispatcher;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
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

test('ScraperToast blocks kol users and isolates scrape runs across specialists', function () {
    $kolUser = User::factory()->create(['role' => 'kol', 'approval_status' => 'approved']);
    $specialistA = User::factory()->create(['role' => 'kol_specialist', 'approval_status' => 'approved']);
    $specialistB = User::factory()->create(['role' => 'kol_specialist', 'approval_status' => 'approved']);

    $kol = Kol::create(['name' => 'Target KOL', 'rate_card' => 1000000, 'is_active' => true]);
    $social = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'target_kol',
        'profile_url' => 'https://www.tiktok.com/@target_kol',
    ]);

    $runB = ScrapeRun::create([
        'kol_social_id' => $social->id,
        'requested_by' => $specialistB->id,
        'status' => ScrapeRun::STATUS_RUNNING,
    ]);

    $this->actingAs($kolUser);

    Livewire::test(ScraperToast::class)
        ->call('startJob', $kol->id, $social->id)
        ->assertForbidden();

    Livewire::test(ScraperToast::class)
        ->call('attachContent', 'non-existent-id')
        ->assertForbidden();

    Livewire::test(ScraperToast::class)
        ->call('cancelJob')
        ->assertForbidden();

    $this->actingAs($specialistA);

    Livewire::test(ScraperToast::class)
        ->call('attachRuns', [$runB->id])
        ->assertSet('runIds', [])
        ->assertSet('job', null);
});

test('scraper services reject unsafe usernames, non-platform URLs, and javascript XSS URLs', function () {
    AppSetting::set('apify_api_token', 'test-token');

    $profileScraper = app(ProfileScraperService::class);
    $badUsername = $profileScraper->startActorRun('tiktok', '../admin?foo=bar');
    expect($badUsername['success'])->toBeFalse();

    expect(ContentScraperService::isAllowedPlatformUrl('tiktok', 'https://www.tiktok.com/@user/video/123'))->toBeTrue()
        ->and(ContentScraperService::isAllowedPlatformUrl('tiktok', 'http://169.254.169.254/latest/meta-data'))->toBeFalse()
        ->and(ContentScraperService::isAllowedPlatformUrl('tiktok', 'https://evil-tiktok.com/@user'))->toBeFalse()
        ->and(ContentScraperService::isAllowedPlatformUrl('instagram', 'javascript:alert(1)'))->toBeFalse();

    expect(ProfileScraperService::sanitizeExternalUrl('javascript:alert(document.cookie)'))->toBeNull()
        ->and(ProfileScraperService::sanitizeExternalUrl('data:text/html,<script>alert(1)</script>'))->toBeNull()
        ->and(ProfileScraperService::sanitizeExternalUrl('https://www.tiktok.com/@creator'))->toBe('https://www.tiktok.com/@creator');

    $kol = Kol::create(['name' => 'XSS Test KOL', 'rate_card' => 500000, 'is_active' => true]);
    $social = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'xsstest',
        'profile_url' => 'javascript:alert(1)',
    ]);
    $content = KolSocialContent::create([
        'kol_social_id' => $social->id,
        'sample_rank' => 1,
        'content_url' => 'javascript:alert(2)',
    ]);

    expect($social->safe_profile_url)->toBeNull()
        ->and($content->safe_content_url)->toBeNull();
});

test('ScrapeDispatcher enforces per-user rate limit', function () {
    Queue::fake();
    AppSetting::set('apify_api_token', 'test-token');

    $user = User::factory()->create(['role' => 'kol_specialist', 'approval_status' => 'approved']);
    RateLimiter::clear("scrape-dispatch:{$user->id}");

    $dispatcher = app(ScrapeDispatcher::class);
    $kol = Kol::create(['name' => 'Rate Limit KOL', 'rate_card' => 500000, 'is_active' => true]);

    for ($i = 1; $i <= 15; $i++) {
        $social = KolSocial::create([
            'kol_id' => $kol->id,
            'platform' => 'tiktok',
            'username' => "user_{$i}",
            'profile_url' => "https://www.tiktok.com/@user_{$i}",
        ]);
        $dispatcher->dispatch($social, $user->id);
    }

    $extraSocial = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'user_16',
        'profile_url' => 'https://www.tiktok.com/@user_16',
    ]);

    expect(fn () => $dispatcher->dispatch($extraSocial, $user->id))
        ->toThrow(\RuntimeException::class);
});
