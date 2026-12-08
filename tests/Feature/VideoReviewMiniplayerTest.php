<?php

use App\Livewire\Videos\ReviewIndex;
use App\Livewire\Videos\ReviewShow;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\User;
use App\Models\VideoSubmission;
use Livewire\Livewire;

test('dedicated review page embeds miniplayer for google drive and direct video links and saves timestamp notes', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kolUser = User::factory()->create(['role' => 'kol']);
    $kol = Kol::create(['name' => 'Ade Review', 'rate_card' => 1000000]);
    $campaign = Campaign::create([
        'name' => 'Torch Miniplayer Test',
        'status' => 'active',
        'budget' => 5000000,
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
    ]);

    $task1 = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Drive',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'status' => 'in_review',
    ]);
    $task2 = $deal->tasks()->create([
        'task_number' => 2,
        'title' => 'VT #2 MP4',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'status' => 'in_review',
    ]);

    $driveSub = VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task1->id,
        'submitted_by' => $specialist->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/1qb2G7UqIlIGkY0rdCPrZ5HaIIfRrkgUrcK/view?usp=drive_link',
        'version' => 1,
        'status' => 'pending_review',
    ]);

    $mp4Sub = VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task2->id,
        'submitted_by' => $specialist->id,
        'submission_type' => 'draft',
        'video_url' => 'https://cdn.torch.id/drafts/video-v2.mp4',
        'version' => 1,
        'status' => 'pending_review',
    ]);

    // RBAC
    $this->actingAs($kolUser)->get(route('videos.reviews.show', $driveSub->id))->assertForbidden();
    $this->actingAs($specialist)->get(route('videos.reviews.show', $driveSub->id))->assertOk();

    // Index links directly to dedicated Review page
    Livewire::test(ReviewIndex::class)
        ->assertSee('Review Draft')
        ->assertDontSee('Buka Draft')
        ->assertSee(route('videos.reviews.show', $driveSub->id));

    // Dedicated ReviewShow page embeds Google Drive /preview
    Livewire::test(ReviewShow::class, ['submissionId' => $driveSub->id])
        ->assertSee('Review: Ade Review')
        ->assertSee('Google Drive')
        ->assertSee('https://drive.google.com/file/d/1qb2G7UqIlIGkY0rdCPrZ5HaIIfRrkgUrcK/preview', false);

    // Direct MP4 page hides revision form until "Minta Revisi" is clicked, and allows direct approval
    $mp4Review = Livewire::test(ReviewShow::class, ['submissionId' => $mp4Sub->id])
        ->assertSee('Direct Video')
        ->assertDontSee('Beri Catatan Revisi')
        ->call('updateSubmissionStatus', 'revision_requested')
        ->assertSee('Beri Catatan Revisi')
        ->assertSee('Capture Detik')
        ->set('newTimestamp', 'dsafs')
        ->set('newNotes', 'Perjelas detail strap tas.')
        ->call('addReviewNote')
        ->assertHasErrors(['newTimestamp'])
        ->set('newTimestamp', '00:18')
        ->set('newNotes', 'Perjelas detail strap tas.')
        ->call('addReviewNote')
        ->assertHasNoErrors()
        ->assertSee('[00:18]')
        ->assertSee('Perjelas detail strap tas.')
        ->call('updateSubmissionStatus', 'approved');

    expect($mp4Sub->fresh()->status)->toBe('approved');

    $reviewId = $mp4Sub->reviews()->first()->id;

    // Delete individual review note via confirmation modal
    $mp4Review->call('confirmDeleteReview', $reviewId)
        ->assertSet('showDeleteReviewModal', true)
        ->call('deleteReview')
        ->assertSet('showDeleteReviewModal', false);

    expect($mp4Sub->reviews()->count())->toBe(0);

    // Delete draft from ReviewShow redirects to index
    $mp4Review->call('confirmDeleteSubmission')
        ->assertSet('showDeleteSubmissionModal', true)
        ->call('deleteSubmission')
        ->assertRedirect(route('videos.reviews'));

    expect(VideoSubmission::find($mp4Sub->id))->toBeNull();

    // Delete draft from ReviewIndex via confirmation modal
    Livewire::test(ReviewIndex::class)
        ->call('confirmDeleteSubmission', $driveSub->id)
        ->assertSet('showDeleteModal', true)
        ->call('deleteSubmission')
        ->assertSet('showDeleteModal', false);

    expect(VideoSubmission::find($driveSub->id))->toBeNull();
});


test('unified video review index supports task-level Input Live and switching to Live & H+7 Tracker tab', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $this->actingAs($specialist);

    $kol = Kol::create(['name' => 'Unified Tracker KOL', 'rate_card' => 2000000]);
    $campaign = Campaign::create([
        'name' => 'Unified Hub Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 2000000,
    ]);
    $task = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Unified',
        'platform' => 'tiktok',
        'content_type' => 'tiktok_video',
        'status' => 'approved',
    ]);

    Livewire::test(ReviewIndex::class)
        ->assertSee('VT #1 Unified')
        ->assertSee('Input Live')
        ->call('openPublishModalForTask', $task->id)
        ->assertSet('showPublishModal', true)
        ->set('publishLiveUrl', 'https://www.tiktok.com/@unified/video/123456')
        ->set('publishDate', now()->toDateString())
        ->call('confirmPublish')
        ->assertSet('showPublishModal', false)
        ->assertSee('https://www.tiktok.com/@unified/video/123456')
        ->assertSee('Scrape Now')
        ->assertSee('H+7 Terjadwal');

    expect($task->fresh()->status)->toBe('published');
});


test('review show displays version switcher and review index locks task context on Upload Draft and Input Live modals', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $this->actingAs($specialist);

    $kol = Kol::create(['name' => 'Context Lock KOL', 'rate_card' => 2000000]);
    $campaign = Campaign::create([
        'name' => 'Context Lock Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 2000000,
    ]);
    $task = $deal->tasks()->create([
        'task_number' => 1,
        'title' => 'VT #1 Context',
        'platform' => 'instagram',
        'content_type' => 'reels',
        'status' => 'pending_draft',
    ]);

    // Upload Draft from task row locks context (hides campaign/task dropdowns)
    Livewire::test(ReviewIndex::class)
        ->call('openSubmitModalForTask', $task->id)
        ->assertSet('submitContextLocked', true)
        ->assertDontSee('Pilih Penugasan Campaign')
        ->set('submitVideoUrl', 'https://drive.google.com/file/d/v1-id/view')
        ->call('saveDraftSubmission')
        ->assertHasNoErrors();

    $v1 = $task->submissions()->where('version', 1)->firstOrFail();
    $v2 = VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'campaign_task_id' => $task->id,
        'submitted_by' => $specialist->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/v2-id/view',
        'version' => 2,
        'status' => 'pending_review',
    ]);

    // ReviewShow renders version switcher dropdown when multiple versions exist
    Livewire::test(ReviewShow::class, ['submissionId' => $v2->id])
        ->assertSee('Pilih versi draft')
        ->assertSee(route('videos.reviews.show', $v1->id))
        ->assertSee(route('videos.reviews.show', $v2->id));

    // Input Live modal uses task platform and today's date without extra dropdowns
    Livewire::test(ReviewIndex::class)
        ->call('openPublishModalForTask', $task->id)
        ->assertSet('publishPlatform', 'instagram')
        ->assertDontSee('Platform Publikasi')
        ->assertDontSee('Tanggal Tayang (T0)')
        ->set('publishLiveUrl', 'https://www.instagram.com/reel/ABC123/')
        ->call('confirmPublish')
        ->assertHasNoErrors();

    $content = \App\Models\Content::where('campaign_task_id', $task->id)->first();
    expect($content)->not->toBeNull()
        ->and($content->platform)->toBe('instagram');
});