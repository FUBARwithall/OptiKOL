<?php

namespace App\Livewire\Videos;

use App\Jobs\ScrapeContentJob;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\CampaignTask;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\User;
use App\Models\VideoReview;
use App\Models\VideoSubmission;
use App\Services\CampaignTaskService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class ReviewIndex extends Component
{
    use WithPagination, Toast;

    public string $search = '';
    public string $statusFilter = 'all';
    public string $platformFilter = 'all';
    public string $submissionTypeFilter = 'all';

    protected $listeners = [
        'content-scraped' => '$refresh',
        'scraper-status-updated' => '$refresh',
    ];

    // Detail Drawer & Review state
    public bool $showReviewDrawer = false;
    public ?string $selectedSubmissionId = null;

    // Form Tambah Catatan Review
    public string $newTimestamp = '';
    public string $newFeedbackType = 'fix';
    public string $newNotes = '';

    // Modal Submit Draft Baru
    public bool $showSubmitModal = false;
    public bool $submitContextLocked = false;
    public string $submitContextLabel = '';
    public string $submitCampaignKolId = '';
    public string $submitCampaignTaskId = '';
    public string $submitSubmissionType = 'draft';
    public string $submitVideoUrl = '';
    public string $submitCaptionDraft = '';

    // Modal Publish Content
    public bool $showPublishModal = false;
    public string $publishSubmissionId = '';
    public string $publishTaskId = '';
    public string $publishContextLabel = '';
    public string $publishPlatform = 'tiktok';
    public string $publishLiveUrl = '';
    public string $publishDate = '';

    // Modal Delete Draft
    public bool $showDeleteModal = false;
    public ?string $deletingSubmissionId = null;
    public string $deletingSubmissionLabel = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => 'all'],
        'platformFilter' => ['except' => 'all'],
    ];

    public function mount(): void
    {
        $this->publishDate = now()->format('Y-m-d');
    }

    public function updatingPlatformFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openReview(string $submissionId): void
    {
        $this->selectedSubmissionId = $submissionId;
        $this->resetReviewForm();
        $this->showReviewDrawer = true;
    }

    public function closeReview(): void
    {
        $this->showReviewDrawer = false;
        $this->selectedSubmissionId = null;
        $this->resetReviewForm();
    }

    public function resetReviewForm(): void
    {
        $this->newTimestamp = '';
        $this->newFeedbackType = 'fix';
        $this->newNotes = '';
    }

    public function addReviewNote(): void
    {
        $this->validate([
            'newNotes' => 'required|string|min:3|max:1000',
            'newTimestamp' => ['nullable', 'string', 'max:10', 'regex:/^(\d{1,2}:)?\d{1,2}:[0-5]\d$/'],
            'newFeedbackType' => 'required|in:general,fix,retake,visual,audio,compliance',
        ], [
            'newTimestamp.regex' => 'Format timestamp harus MM:SS (contoh: 00:24).',
        ]);

        if (! $this->selectedSubmissionId) {
            return;
        }

        $reviewerId = Auth::id();
        abort_unless($reviewerId !== null, 403);

        VideoReview::create([
            'video_submission_id' => $this->selectedSubmissionId,
            'reviewer_id' => $reviewerId,
            'timestamp_marker' => $this->newTimestamp ?: null,
            'feedback_type' => $this->newFeedbackType,
            'notes' => $this->newNotes,
            'is_resolved' => false,
        ]);

        // Otomatis ubah status submission jadi revision_requested jika sebelumnya pending_review
        $sub = VideoSubmission::find($this->selectedSubmissionId);
        if ($sub && $sub->status === 'pending_review') {
            $sub->update(['status' => 'revision_requested']);
            app(CampaignTaskService::class)->syncTaskStatusFromSubmission($sub);
        }

        $this->resetReviewForm();
        $this->success('Catatan review berhasil ditambahkan.');
    }

    public function updateSubmissionStatus(string $status): void
    {
        if (! in_array($status, ['pending_review', 'revision_requested', 'approved', 'published'])) {
            return;
        }

        $sub = VideoSubmission::find($this->selectedSubmissionId);
        if ($sub) {
            $sub->update(['status' => $status]);
            app(CampaignTaskService::class)->syncTaskStatusFromSubmission($sub);
            $this->success("Status draft berhasil diubah menjadi: " . strtoupper(str_replace('_', ' ', $status)));
        }
    }

    public function updatedSubmitCampaignKolId(string $value): void
    {
        $this->submitCampaignTaskId = '';
        if ($value !== '') {
            $tasks = CampaignTask::where('campaign_kol_id', $value)
                ->where('status', '!=', 'cancelled')
                ->orderBy('task_number')
                ->get();
            if ($tasks->count() === 1) {
                $this->submitCampaignTaskId = $tasks->first()->id;
            }
        }
    }

    public function openSubmitModal(): void
    {
        $this->reset(['submitCampaignKolId', 'submitCampaignTaskId', 'submitSubmissionType', 'submitVideoUrl', 'submitCaptionDraft']);
        $this->submitContextLocked = false;
        $this->submitContextLabel = '';
        $this->submitSubmissionType = 'draft';
        $this->showSubmitModal = true;
    }

    public function saveDraftSubmission(): void
    {
        $this->validate([
            'submitCampaignKolId' => 'required|exists:campaign_kol,id',
            'submitCampaignTaskId' => 'nullable|uuid|exists:campaign_tasks,id',
            'submitSubmissionType' => 'required|in:draft,published',
            'submitVideoUrl' => 'required|url:http,https|max:1000',
            'submitCaptionDraft' => 'nullable|string|max:2000',
        ]);

        $taskId = $this->submitCampaignTaskId !== '' ? $this->submitCampaignTaskId : null;
        if ($taskId) {
            $belongs = CampaignTask::where('id', $taskId)
                ->where('campaign_kol_id', $this->submitCampaignKolId)
                ->exists();
            if (! $belongs) {
                $this->addError('submitCampaignTaskId', 'Task tidak sesuai dengan deal yang dipilih.');
                return;
            }
        }

        $taskService = app(CampaignTaskService::class);
        $nextVersion = $taskService->nextVersionFor($this->submitCampaignKolId, $taskId);

        $submitterId = Auth::id();
        abort_unless($submitterId !== null, 403);

        $sub = VideoSubmission::create([
            'campaign_kol_id' => $this->submitCampaignKolId,
            'campaign_task_id' => $taskId,
            'submitted_by' => $submitterId,
            'submission_type' => $this->submitSubmissionType,
            'video_url' => $this->submitVideoUrl,
            'caption_draft' => $this->submitCaptionDraft,
            'version' => $nextVersion,
            'status' => 'pending_review',
        ]);

        $taskService->syncTaskStatusFromSubmission($sub);

        $this->showSubmitModal = false;
        $this->success('Draft video berhasil diajukan untuk review.');
    }

    public function openPublishModal(string $submissionId): void
    {
        $this->publishSubmissionId = $submissionId;
        $sub = VideoSubmission::with(['campaignKol.kol.socials', 'campaignKol.campaign', 'campaignTask'])->find($submissionId);
        $this->publishTaskId = (string) ($sub?->campaign_task_id ?? '');
        $this->publishPlatform = $sub?->campaignTask?->platform
            ?: ($sub?->campaignKol?->kol?->socials?->first()?->platform ?? 'tiktok');
        $this->publishContextLabel = collect([
            $sub?->campaignTask ? ('VT #' . $sub->campaignTask->task_number . ' · ' . $sub->campaignTask->title) : null,
            $sub?->campaignKol?->kol?->name,
            $sub?->campaignKol?->campaign?->name,
            strtoupper($this->publishPlatform),
        ])->filter()->join(' · ');
        $this->publishLiveUrl = '';
        $this->publishDate = now()->format('Y-m-d');
        $this->showPublishModal = true;
    }

    public function openPublishModalForTask(string $taskId): void
    {
        $task = CampaignTask::with([
            'campaignKol.kol.socials',
            'campaignKol.campaign',
            'submissions' => fn ($q) => $q->latest('version'),
        ])->findOrFail($taskId);

        $latestSub = $task->submissions->first();
        $this->publishTaskId = $task->id;
        $this->publishSubmissionId = (string) ($latestSub?->id ?? '');
        $this->publishPlatform = $task->platform
            ?: ($task->campaignKol?->kol?->socials?->first()?->platform ?? 'tiktok');
        $this->publishContextLabel = collect([
            'VT #' . $task->task_number . ' · ' . $task->title,
            $task->campaignKol?->kol?->name,
            $task->campaignKol?->campaign?->name,
            strtoupper($this->publishPlatform),
        ])->filter()->join(' · ');
        $this->publishLiveUrl = '';
        $this->publishDate = now()->format('Y-m-d');
        $this->showPublishModal = true;
    }

    public function openSubmitModalForTask(string $taskId): void
    {
        $task = CampaignTask::with(['campaignKol.kol', 'campaignKol.campaign'])->findOrFail($taskId);
        $this->submitContextLocked = true;
        $this->submitContextLabel = collect([
            'VT #' . $task->task_number . ' · ' . $task->title,
            $task->campaignKol?->kol?->name,
            $task->campaignKol?->campaign?->name,
            strtoupper($task->platform),
        ])->filter()->join(' · ');
        $this->submitCampaignKolId = $task->campaign_kol_id;
        $this->submitCampaignTaskId = $task->id;
        $this->submitSubmissionType = 'draft';
        $this->submitVideoUrl = '';
        $this->submitCaptionDraft = '';
        $this->showSubmitModal = true;
    }

    public function confirmPublish(): void
    {
        $this->validate([
            'publishPlatform' => 'required|in:tiktok,instagram,youtube',
            'publishLiveUrl' => 'required|url',
        ]);

        $effectivePublishDate = $this->publishDate !== '' ? $this->publishDate : now()->toDateString();

        $sub = $this->publishSubmissionId !== '' ? VideoSubmission::find($this->publishSubmissionId) : null;
        $task = $this->publishTaskId !== '' ? CampaignTask::find($this->publishTaskId) : null;

        if (! $sub && ! $task) {
            $this->error('Pilih draft atau task konten terlebih dahulu.');
            return;
        }

        if ($sub) {
            $sub->update([
                'status' => 'published',
                'live_content_url' => $this->publishLiveUrl,
            ]);
        } else {
            $taskService = app(CampaignTaskService::class);
            $nextVersion = $taskService->nextVersionFor($task->campaign_kol_id, $task->id);
            $sub = VideoSubmission::create([
                'campaign_kol_id' => $task->campaign_kol_id,
                'campaign_task_id' => $task->id,
                'submitted_by' => Auth::id() ?? User::first()?->id,
                'submission_type' => 'published',
                'video_url' => $this->publishLiveUrl,
                'live_content_url' => $this->publishLiveUrl,
                'version' => $nextVersion,
                'status' => 'published',
            ]);
        }

        app(CampaignTaskService::class)->syncTaskStatusFromSubmission($sub);

        Content::create([
            'campaign_kol_id' => $sub->campaign_kol_id,
            'campaign_task_id' => $sub->campaign_task_id,
            'video_submission_id' => $sub->id,
            'platform' => $this->publishPlatform,
            'content_url' => $this->publishLiveUrl,
            'published_at' => $effectivePublishDate,
            'scrape_due_at' => \Carbon\Carbon::parse($effectivePublishDate)->addDays(7),
            'scrape_status' => 'pending',
        ]);

        $this->showPublishModal = false;
        $this->publishSubmissionId = '';
        $this->publishTaskId = '';
        if ($this->showReviewDrawer) {
            $this->showReviewDrawer = false;
        }

        $this->success('Video berhasil ditandai LIVE! Jadwal scraping H+7 telah otomatis diagendakan.');
    }

    public function triggerScrape(string $contentId): void
    {
        if (! app(\App\Services\Scraper\ProfileScraperService::class)->hasConfiguredToken()) {
            $this->error('Token Apify belum dikonfigurasi. Silakan isi di menu Pengaturan API.');
            return;
        }

        $content = Content::with('campaignKol.kol')->find($contentId);
        if (! $content) {
            $this->error('Konten tidak ditemukan.');
            return;
        }

        $content->update(['scrape_status' => 'in_progress']);
        ScrapeContentJob::dispatch($content->id);

        $this->dispatch('content-scrape-started', contentId: $content->id);
        $this->info("Scraping H+7 {$content->platform} berjalan di latar belakang...");
    }

    public function confirmDeleteSubmission(string $submissionId): void
    {
        $sub = VideoSubmission::with('campaignKol.kol')->findOrFail($submissionId);
        $this->deletingSubmissionId = $sub->id;
        $this->deletingSubmissionLabel = ($sub->campaignKol?->kol?->name ?? 'Kreator') . ' · v' . $sub->version;
        $this->showDeleteModal = true;
    }

    public function deleteSubmission(): void
    {
        if ($this->deletingSubmissionId) {
            $sub = VideoSubmission::findOrFail($this->deletingSubmissionId);
            $sub->reviews()->delete();
            $sub->delete();

            if ($this->selectedSubmissionId === $this->deletingSubmissionId) {
                $this->closeReview();
            }

            $this->success('Draft video berhasil dihapus.');
        }

        $this->showDeleteModal = false;
        $this->deletingSubmissionId = null;
        $this->deletingSubmissionLabel = '';
    }

    public function render()
    {
        // Unified Individual Task list (Draft + Live + H+7 Scrape status in one table)
        $tasksQuery = CampaignTask::query()
            ->with([
                'campaignKol.campaign',
                'campaignKol.kol',
                'submissions' => fn ($q) => $q->latest('version'),
                'contents' => fn ($q) => $q->with('metrics')->latest('published_at'),
            ])
            ->where('status', '!=', 'cancelled')
            ->whereHas('campaignKol', fn ($q) => $q->whereNotIn('deal_status', ['rejected']))
            ->when($this->search, function (Builder $q) {
                $q->where(function ($sub) {
                    $sub->where('title', 'ilike', "%{$this->search}%")
                        ->orWhereHas('campaignKol.kol', fn ($k) => $k->where('name', 'ilike', "%{$this->search}%")->orWhere('username', 'ilike', "%{$this->search}%"))
                        ->orWhereHas('campaignKol.campaign', fn ($c) => $c->where('name', 'ilike', "%{$this->search}%"));
                });
            })
            ->when($this->platformFilter !== 'all', fn (Builder $q) => $q->where('platform', $this->platformFilter))
            ->when($this->statusFilter !== 'all', fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->latest('updated_at');

        $tasks = $tasksQuery->paginate(12);

        // Selected submission for drawer
        $activeSubmission = $this->selectedSubmissionId
            ? VideoSubmission::with(['campaignKol.campaign', 'campaignKol.kol', 'campaignTask', 'submitter', 'reviews.reviewer'])
                ->find($this->selectedSubmissionId)
            : null;

        $activeEmbed = $this->resolveEmbedConfig($activeSubmission?->video_url);

        // Unified KPI Counts
        $totalTasks = CampaignTask::where('status', '!=', 'cancelled')->count();
        $pendingReviews = CampaignTask::where('status', 'in_review')->count();
        $revisionRequests = CampaignTask::where('status', 'revision_requested')->count();
        $publishedCount = CampaignTask::whereIn('status', ['published', 'completed'])->count();
        $pendingScrapes = Content::whereIn('scrape_status', ['pending', 'scheduled'])->count();
        $totalViewsTracked = (int) ContentMetric::sum('views');

        // Data CampaignKol untuk modal submit draft baru
        $availableDeals = CampaignKol::with(['kol', 'campaign', 'tasks'])->latest()->get();
        $availableTasksForDeal = $this->submitCampaignKolId
            ? CampaignTask::where('campaign_kol_id', $this->submitCampaignKolId)
                ->where('status', '!=', 'cancelled')
                ->orderBy('task_number')
                ->get()
            : collect();

        return view('livewire.videos.review-index', [
            'tasks' => $tasks,
            'activeSubmission' => $activeSubmission,
            'activeEmbed' => $activeEmbed,
            'totalTasks' => $totalTasks,
            'pendingReviews' => $pendingReviews,
            'revisionRequests' => $revisionRequests,
            'publishedCount' => $publishedCount,
            'pendingScrapes' => $pendingScrapes,
            'totalViewsTracked' => $totalViewsTracked,
            'availableDeals' => $availableDeals,
            'availableTasksForDeal' => $availableTasksForDeal,
        ])->layout('layouts.app');
    }

    /**
     * Resolve embeddable miniplayer configuration for common draft video URLs.
     *
     * @return array{type: 'video'|'iframe'|'link', src: string, provider: string}
     */
    public static function resolveEmbedConfig(?string $url): array
    {
        $cleanUrl = trim((string) $url);
        if ($cleanUrl === '') {
            return ['type' => 'link', 'src' => '', 'provider' => 'Link'];
        }

        $path = strtolower((string) (parse_url($cleanUrl, PHP_URL_PATH) ?? ''));
        if (preg_match('/\.(mp4|webm|mov|m4v)$/', $path)) {
            return ['type' => 'video', 'src' => $cleanUrl, 'provider' => 'Direct Video'];
        }

        if (str_contains($cleanUrl, 'drive.google.com') && preg_match('/(?:\/file\/d\/|[?&]id=)([a-zA-Z0-9_-]+)/', $cleanUrl, $m)) {
            return [
                'type' => 'iframe',
                'src' => "https://drive.google.com/file/d/{$m[1]}/preview",
                'provider' => 'Google Drive',
            ];
        }

        if (preg_match('/(?:youtube\.com\/(?:watch\?v=|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/', $cleanUrl, $m)) {
            return [
                'type' => 'iframe',
                'src' => "https://www.youtube.com/embed/{$m[1]}",
                'provider' => 'YouTube',
            ];
        }

        if (preg_match('/loom\.com\/share\/([a-zA-Z0-9]+)/', $cleanUrl, $m)) {
            return [
                'type' => 'iframe',
                'src' => "https://www.loom.com/embed/{$m[1]}",
                'provider' => 'Loom',
            ];
        }

        return ['type' => 'link', 'src' => $cleanUrl, 'provider' => 'External Link'];
    }
}
