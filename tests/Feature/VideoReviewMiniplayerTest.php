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

    $driveSub = VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'submitted_by' => $specialist->id,
        'submission_type' => 'draft',
        'video_url' => 'https://drive.google.com/file/d/1qb2G7UqIlIGkY0rdCPrZ5HaIIfRrkgUrcK/view?usp=drive_link',
        'version' => 1,
        'status' => 'pending_review',
    ]);

    $mp4Sub = VideoSubmission::create([
        'campaign_kol_id' => $deal->id,
        'submitted_by' => $specialist->id,
        'submission_type' => 'draft',
        'video_url' => 'https://cdn.torch.id/drafts/video-v2.mp4',
        'version' => 2,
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

    // Direct MP4 page hides revision form until "Minta Revisi" is clicked, and blocks approval while unresolved notes exist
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

    // Still revision_requested because note is unresolved
    expect($mp4Sub->fresh()->status)->toBe('revision_requested');

    $reviewId = $mp4Sub->reviews()->first()->id;
    $mp4Review->call('toggleResolve', $reviewId)
        ->call('updateSubmissionStatus', 'approved');

    expect($mp4Sub->fresh()->status)->toBe('approved');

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
