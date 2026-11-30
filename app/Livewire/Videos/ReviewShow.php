<?php

namespace App\Livewire\Videos;

use App\Models\Content;
use App\Models\User;
use App\Models\VideoReview;
use App\Models\VideoSubmission;
use App\Services\CampaignTaskService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Mary\Traits\Toast;

class ReviewShow extends Component
{
    use Toast;

    public string $submissionId;

    // Form Tambah Catatan Review
    public string $newTimestamp = '';
    public string $newFeedbackType = 'fix';
    public string $newNotes = '';

    // Modal Publish Content
    public bool $showPublishModal = false;
    public string $publishPlatform = 'tiktok';
    public string $publishLiveUrl = '';
    public string $publishDate = '';

    // Delete confirmation modals
    public bool $showDeleteReviewModal = false;
    public ?string $deletingReviewId = null;
    public bool $showDeleteSubmissionModal = false;

    public function mount(string $submissionId): void
    {
        $this->submissionId = $submissionId;
        $this->publishDate = now()->format('Y-m-d');
    }

    public function addReviewNote(): void
    {
        $sub = VideoSubmission::findOrFail($this->submissionId);
        if ($sub->status !== 'revision_requested') {
            $this->error('Klik "Minta Revisi" terlebih dahulu sebelum menambahkan catatan revisi.');
            return;
        }

        $this->validate([
            'newNotes' => 'required|string|min:3|max:1000',
            'newTimestamp' => ['nullable', 'string', 'max:10', 'regex:/^(\d{1,2}:)?\d{1,2}:[0-5]\d$/'],
            'newFeedbackType' => 'required|in:general,fix,retake,visual,audio,compliance',
        ], [
            'newTimestamp.regex' => 'Format timestamp harus MM:SS (contoh: 00:24).',
        ]);

        VideoReview::create([
            'video_submission_id' => $this->submissionId,
            'reviewer_id' => Auth::id() ?? User::first()->id,
            'timestamp_marker' => $this->newTimestamp ?: null,
            'feedback_type' => $this->newFeedbackType,
            'notes' => $this->newNotes,
            'is_resolved' => false,
        ]);

        $this->reset(['newTimestamp', 'newNotes']);
        $this->newFeedbackType = 'fix';
        $this->success('Catatan review berhasil ditambahkan.');
    }

    public function toggleResolve(string $reviewId): void
    {
        $review = VideoReview::where('video_submission_id', $this->submissionId)->find($reviewId);
        if ($review) {
            $review->update(['is_resolved' => ! $review->is_resolved]);
            $this->success($review->is_resolved ? 'Catatan ditandai selesai.' : 'Catatan dibuka kembali.');
        }
    }

    public function updateSubmissionStatus(string $status): void
    {
        if (! in_array($status, ['pending_review', 'revision_requested', 'approved', 'published'], true)) {
            return;
        }

        $sub = VideoSubmission::findOrFail($this->submissionId);

        if ($status === 'approved' && $sub->reviews()->where('is_resolved', false)->exists()) {
            $this->error('Selesaikan (centang) semua catatan revisi terlebih dahulu sebelum menyetujui draft.');
            return;
        }

        $sub->update(['status' => $status]);
        app(CampaignTaskService::class)->syncTaskStatusFromSubmission($sub);
        $this->success('Status draft berhasil diubah menjadi: ' . strtoupper(str_replace('_', ' ', $status)));
    }

    public function openPublishModal(): void
    {
        $sub = VideoSubmission::with('campaignKol.kol.socials')->findOrFail($this->submissionId);
        $this->publishPlatform = $sub->campaignKol?->kol?->socials?->first()?->platform ?? 'tiktok';
        $this->publishLiveUrl = '';
        $this->publishDate = now()->format('Y-m-d');
        $this->showPublishModal = true;
    }

    public function confirmPublish(): void
    {
        $this->validate([
            'publishPlatform' => 'required|in:tiktok,instagram,youtube',
            'publishLiveUrl' => 'required|url',
            'publishDate' => 'required|date',
        ]);

        $sub = VideoSubmission::findOrFail($this->submissionId);
        $sub->update([
            'status' => 'published',
            'live_content_url' => $this->publishLiveUrl,
        ]);

        app(CampaignTaskService::class)->syncTaskStatusFromSubmission($sub);

        Content::create([
            'campaign_kol_id' => $sub->campaign_kol_id,
            'campaign_task_id' => $sub->campaign_task_id,
            'video_submission_id' => $sub->id,
            'platform' => $this->publishPlatform,
            'content_url' => $this->publishLiveUrl,
            'published_at' => $this->publishDate,
            'scrape_due_at' => Carbon::parse($this->publishDate)->addDays(7),
            'scrape_status' => 'pending',
        ]);

        $this->showPublishModal = false;
        $this->success('Video berhasil ditandai LIVE! Jadwal scraping H+7 telah otomatis diagendakan.');
    }

    public function confirmDeleteReview(string $reviewId): void
    {
        $exists = VideoReview::where('video_submission_id', $this->submissionId)
            ->whereKey($reviewId)
            ->exists();

        if (! $exists) {
            return;
        }

        $this->deletingReviewId = $reviewId;
        $this->showDeleteReviewModal = true;
    }

    public function deleteReview(): void
    {
        if ($this->deletingReviewId) {
            VideoReview::where('video_submission_id', $this->submissionId)
                ->whereKey($this->deletingReviewId)
                ->delete();

            $this->success('Catatan revisi berhasil dihapus.');
        }

        $this->showDeleteReviewModal = false;
        $this->deletingReviewId = null;
    }

    public function confirmDeleteSubmission(): void
    {
        $this->showDeleteSubmissionModal = true;
    }

    public function deleteSubmission(): void
    {
        $sub = VideoSubmission::findOrFail($this->submissionId);
        $sub->reviews()->delete();
        $sub->delete();

        $this->showDeleteSubmissionModal = false;
        session()->flash('success', 'Draft video berhasil dihapus.');
        $this->redirectRoute('videos.reviews');
    }

    public function render()
    {
        $submission = VideoSubmission::with([
            'campaignKol.campaign',
            'campaignKol.kol',
            'campaignTask',
            'submitter',
            'reviews.reviewer',
        ])->findOrFail($this->submissionId);

        $embed = ReviewIndex::resolveEmbedConfig($submission->video_url);
        $unresolvedCount = $submission->reviews->where('is_resolved', false)->count();

        return view('livewire.videos.review-show', [
            'submission' => $submission,
            'embed' => $embed,
            'unresolvedCount' => $unresolvedCount,
            'canAddRevision' => $submission->status === 'revision_requested',
        ])->layout('layouts.app');
    }
}
