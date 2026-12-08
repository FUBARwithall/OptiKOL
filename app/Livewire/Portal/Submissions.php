<?php

namespace App\Livewire\Portal;

use App\Models\CampaignKol;
use App\Models\CampaignTask;
use App\Models\Content;
use App\Models\Kol;
use App\Models\VideoSubmission;
use App\Services\CampaignTaskService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class Submissions extends Component
{
    use WithPagination, Toast;

    #[Url(except: '')]
    public string $campaignKolId = '';

    #[Url(except: '')]
    public string $campaignTaskId = '';

    public string $statusFilter = 'all';

    // Modal Submit Draft Baru
    public bool $showSubmitModal = false;
    public string $submitCampaignKolId = '';
    public string $submitCampaignTaskId = '';
    public string $submitSubmissionType = 'draft';
    public string $submitVideoUrl = '';
    public string $submitCaptionDraft = '';
    public string $submitPlatform = 'tiktok';
    public string $submitPublishedDate = '';

    // Modal Lapor Live Post (untuk draft berstatus approved)
    public bool $showPublishModal = false;
    public string $publishSubmissionId = '';
    public string $publishCampaignLabel = '';
    public string $publishPlatform = 'tiktok';
    public string $publishLiveUrl = '';
    public string $publishDate = '';

    public function mount(): void
    {
        $this->publishDate = now()->format('Y-m-d');
        $this->submitPublishedDate = now()->format('Y-m-d');

        $kol = $this->resolveKol();
        if (! $kol) {
            return;
        }

        $requestedPublishId = request()->query('publishSubmissionId');
        if (is_string($requestedPublishId) && $requestedPublishId !== '') {
            $approvedSub = VideoSubmission::whereHas('campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
                ->where('status', 'approved')
                ->find($requestedPublishId);

            if ($approvedSub) {
                $this->openPublishModal($approvedSub->id);
                return;
            }
        }

        if ($this->campaignKolId !== '') {
            if (CampaignKol::where('kol_id', $kol->id)->where('id', $this->campaignKolId)->exists()) {
                $this->openSubmitModal($this->campaignKolId, $this->campaignTaskId ?: null);
            }
        }
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSubmitCampaignKolId(string $value): void
    {
        $this->submitCampaignTaskId = '';
        if ($value === '') {
            return;
        }

        $tasks = CampaignTask::where('campaign_kol_id', $value)
            ->where('status', '!=', 'cancelled')
            ->orderBy('task_number')
            ->get();

        if ($tasks->count() === 1) {
            $first = $tasks->first();
            $this->submitCampaignTaskId = $first->id;
            $this->submitPlatform = $first->platform;
        }
    }

    public function updatedSubmitCampaignTaskId(string $value): void
    {
        if ($value !== '') {
            $task = CampaignTask::find($value);
            if ($task && in_array($task->platform, ['tiktok', 'instagram', 'youtube'], true)) {
                $this->submitPlatform = $task->platform;
            }
        }
    }

    public function openSubmitModal(?string $campaignKolId = null, ?string $campaignTaskId = null): void
    {
        $kol = $this->resolveKol()?->load('socials');
        $this->reset(['submitVideoUrl', 'submitCaptionDraft', 'submitCampaignTaskId']);
        $this->submitSubmissionType = 'draft';
        $this->submitCampaignKolId = $campaignKolId ?? '';
        $this->submitPlatform = $kol?->socials?->first()?->platform ?? 'tiktok';

        if ($this->submitCampaignKolId !== '') {
            if ($campaignTaskId) {
                $task = CampaignTask::where('campaign_kol_id', $this->submitCampaignKolId)->find($campaignTaskId);
                if ($task) {
                    $this->submitCampaignTaskId = $task->id;
                    $this->submitPlatform = $task->platform;
                }
            } else {
                $this->updatedSubmitCampaignKolId($this->submitCampaignKolId);
            }
        }

        $this->submitPublishedDate = now()->format('Y-m-d');
        $this->showSubmitModal = true;
    }

    public function saveSubmission(): void
    {
        $kol = $this->resolveKol();
        if (! $kol) {
            $this->error('Profil KOL Anda belum ditautkan.');
            return;
        }

        $rules = [
            'submitCampaignKolId' => 'required|uuid',
            'submitCampaignTaskId' => 'nullable|uuid',
            'submitSubmissionType' => 'required|in:draft,published',
            'submitVideoUrl' => 'required|url:http,https|max:1000',
            'submitCaptionDraft' => 'nullable|string|max:2000',
        ];

        if ($this->submitSubmissionType === 'published') {
            $rules['submitPlatform'] = 'required|in:tiktok,instagram,youtube';
            $rules['submitPublishedDate'] = 'required|date';
        }

        $this->validate($rules, [
            'submitCampaignKolId.required' => 'Pilih kampanye terlebih dahulu.',
            'submitVideoUrl.required' => 'Tautan video wajib diisi.',
            'submitVideoUrl.url' => 'Format URL video tidak valid.',
        ]);

        // Ownership guard: ensure the CampaignKol belongs to the logged-in KOL
        $deal = CampaignKol::with('campaign')
            ->where('kol_id', $kol->id)
            ->findOrFail($this->submitCampaignKolId);

        if ($deal->campaign?->isLocked()) {
            $this->error('Kampanye ini sudah berstatus Selesai dan dikunci.');
            return;
        }

        $taskId = $this->submitCampaignTaskId !== '' ? $this->submitCampaignTaskId : null;
        if ($taskId) {
            $task = CampaignTask::where('id', $taskId)
                ->where('campaign_kol_id', $deal->id)
                ->firstOrFail();
            $taskId = $task->id;
        }

        DB::transaction(function () use ($deal, $taskId) {
            $taskService = app(CampaignTaskService::class);
            $nextVersion = $taskService->nextVersionFor($deal->id, $taskId);
            $cleanUrl = trim($this->submitVideoUrl);
            $isPublished = $this->submitSubmissionType === 'published';

            $submission = VideoSubmission::create([
                'campaign_kol_id' => $deal->id,
                'campaign_task_id' => $taskId,
                'submitted_by' => Auth::id(),
                'submission_type' => $this->submitSubmissionType,
                'video_url' => $cleanUrl,
                'live_content_url' => $isPublished ? $cleanUrl : null,
                'caption_draft' => trim($this->submitCaptionDraft) ?: null,
                'version' => $nextVersion,
                'status' => $isPublished ? 'published' : 'pending_review',
            ]);

            $taskService->syncTaskStatusFromSubmission($submission);

            if ($isPublished) {
                $publishedAt = Carbon::parse($this->submitPublishedDate);
                Content::updateOrCreate(
                    ['video_submission_id' => $submission->id],
                    [
                        'campaign_kol_id' => $deal->id,
                        'campaign_task_id' => $taskId,
                        'platform' => $this->submitPlatform,
                        'content_url' => $cleanUrl,
                        'published_at' => $publishedAt->toDateString(),
                        'scrape_due_at' => $publishedAt->copy()->addDays(7)->toDateString(),
                        'scrape_status' => 'pending',
                    ]
                );
            }
        });

        $isPublished = $this->submitSubmissionType === 'published';
        $this->showSubmitModal = false;
        $this->reset(['submitCampaignKolId', 'submitCampaignTaskId', 'submitVideoUrl', 'submitCaptionDraft']);
        $this->success($isPublished
            ? 'Tautan konten live berhasil dikirim dan masuk jadwal tracking H+7.'
            : 'Video draft berhasil dikirim ke tim internal untuk direview.');
    }

    public function openPublishModal(string $submissionId): void
    {
        $kol = $this->resolveKol();
        if (! $kol) {
            $this->error('Profil KOL Anda belum ditautkan.');
            return;
        }

        $sub = VideoSubmission::with(['campaignKol.campaign', 'campaignKol.kol.socials'])
            ->whereHas('campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
            ->findOrFail($submissionId);

        if ($sub->status !== 'approved') {
            $this->error('Hanya draft berstatus Approved yang dapat dilaporkan sebagai konten live.');
            return;
        }

        $this->publishSubmissionId = $sub->id;
        $this->publishCampaignLabel = ($sub->campaignKol?->campaign?->name ?? 'Kampanye') . ' · Draft v' . $sub->version;
        $this->publishPlatform = $sub->campaignKol?->kol?->socials?->first()?->platform ?? 'tiktok';
        $this->publishLiveUrl = (string) ($sub->live_content_url ?? '');
        $this->publishDate = now()->format('Y-m-d');
        $this->showPublishModal = true;
    }

    public function confirmPublish(): void
    {
        $kol = $this->resolveKol();
        if (! $kol) {
            $this->error('Profil KOL Anda belum ditautkan.');
            return;
        }

        $this->validate([
            'publishSubmissionId' => 'required|uuid',
            'publishPlatform' => 'required|in:tiktok,instagram,youtube',
            'publishLiveUrl' => 'required|url:http,https|max:1000',
            'publishDate' => 'required|date',
        ], [
            'publishLiveUrl.required' => 'Tautan postingan live wajib diisi.',
            'publishLiveUrl.url' => 'Format URL postingan live tidak valid.',
            'publishDate.required' => 'Tanggal tayang wajib diisi.',
        ]);

        $sub = VideoSubmission::whereHas('campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
            ->findOrFail($this->publishSubmissionId);

        if ($sub->status !== 'approved') {
            $this->error('Draft ini belum berstatus Approved atau sudah dipublikasikan.');
            return;
        }

        DB::transaction(function () use ($sub) {
            $liveUrl = trim($this->publishLiveUrl);
            $publishedAt = Carbon::parse($this->publishDate);

            $sub->update([
                'status' => 'published',
                'live_content_url' => $liveUrl,
            ]);

            app(CampaignTaskService::class)->syncTaskStatusFromSubmission($sub);

            Content::updateOrCreate(
                ['video_submission_id' => $sub->id],
                [
                    'campaign_kol_id' => $sub->campaign_kol_id,
                    'campaign_task_id' => $sub->campaign_task_id,
                    'platform' => $this->publishPlatform,
                    'content_url' => $liveUrl,
                    'published_at' => $publishedAt->toDateString(),
                    'scrape_due_at' => $publishedAt->copy()->addDays(7)->toDateString(),
                    'scrape_status' => 'pending',
                ]
            );
        });

        $this->showPublishModal = false;
        $this->reset(['publishSubmissionId', 'publishLiveUrl', 'publishCampaignLabel']);
        $this->success('Konten live berhasil dilaporkan! Jadwal tracking performa H+7 otomatis tercatat.');
    }

    protected function resolveKol(): ?Kol
    {
        return Auth::user()?->resolveKolProfile();
    }

    public function render()
    {
        $kol = $this->resolveKol();

        $deals = $kol
            ? CampaignKol::with('campaign')
                ->where('kol_id', $kol->id)
                ->whereHas('campaign', fn ($q) => $q->where('status', '!=', 'completed'))
                ->latest()
                ->get()
            : collect();

        $submissions = $kol
            ? VideoSubmission::with(['campaignKol.campaign', 'campaignTask', 'reviews', 'content'])
                ->whereHas('campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
                ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
                ->latest()
                ->paginate(10)
            : VideoSubmission::whereRaw('1 = 0')->paginate(10);

        $availableTasks = ($kol && $this->submitCampaignKolId !== '')
            ? CampaignTask::where('campaign_kol_id', $this->submitCampaignKolId)
                ->whereHas('campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
                ->where('status', '!=', 'cancelled')
                ->orderBy('task_number')
                ->get()
            : collect();

        return view('livewire.portal.submissions', [
            'kol' => $kol,
            'deals' => $deals,
            'submissions' => $submissions,
            'availableTasks' => $availableTasks,
        ])->layout('layouts.app');
    }
}
