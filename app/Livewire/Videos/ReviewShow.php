<?php

namespace App\Livewire\Videos;

use App\Models\VideoReview;
use App\Models\VideoSubmission;
use App\Services\CampaignTaskService;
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

    // Delete confirmation modals
    public bool $showDeleteReviewModal = false;
    public ?string $deletingReviewId = null;
    public bool $showDeleteSubmissionModal = false;

    public function mount(string $submissionId): void
    {
        $this->submissionId = $submissionId;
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

    public function updateSubmissionStatus(string $status): void
    {
        if (! in_array($status, ['pending_review', 'revision_requested', 'approved', 'published'], true)) {
            return;
        }

        $sub = VideoSubmission::findOrFail($this->submissionId);
        $sub->update(['status' => $status]);
        app(CampaignTaskService::class)->syncTaskStatusFromSubmission($sub);
        $this->success('Status draft berhasil diubah menjadi: ' . strtoupper(str_replace('_', ' ', $status)));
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

        $versions = VideoSubmission::query()
            ->when(
                $submission->campaign_task_id,
                fn ($q) => $q->where('campaign_task_id', $submission->campaign_task_id),
                fn ($q) => $q->where('campaign_kol_id', $submission->campaign_kol_id)
            )
            ->orderByDesc('version')
            ->get(['id', 'version', 'status']);

        return view('livewire.videos.review-show', [
            'submission' => $submission,
            'embed' => $embed,
            'versions' => $versions,
            'canAddRevision' => $submission->status === 'revision_requested',
        ])->layout('layouts.app');
    }
}
