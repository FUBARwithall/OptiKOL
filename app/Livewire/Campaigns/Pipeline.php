<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\CampaignTask;
use App\Models\Kol;
use App\Services\KolRecommendationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Mary\Traits\Toast;

class Pipeline extends Component
{
    use Toast;

    #[On('tasks-updated')]
    public function refreshPipeline(): void
    {
        // Trigger re-render after TaskManagerModal saves
    }

    #[Url(except: '')]
    public string $campaignId = '';

    #[Url(except: '')]
    public string $search = '';

    // Recommendation Modal
    public bool $showRecommendationModal = false;
    public ?array $recommendationResult = null;
    public array $selectedKolIds = [];
    /** @var array<string, string> */
    public array $customRates = [];
    public bool $autoCreateTasks = false;
    public bool $isGenerating = false;

    // Recommendation Configuration / Filters
    public array $filterPlatforms = [];
    public array $filterTiers = [];
    public string $filterBudgetCap = '';
    public int $filterMaxBundle = 5;

    // Quick edit modal
    public bool $showEditModal = false;
    public ?string $editingDealId = null;
    public string $editDealStatus = 'contacted';
    public string $editAgreedRate = '';
    public string $editKolName = '';
    public string $editCampaignName = '';

    // Remove deal confirmation modal
    public bool $showDeleteModal = false;

    // Crucial stage transition confirmation modal
    public bool $showTransitionModal = false;
    public ?string $transitionDealId = null;
    public string $transitionTargetStatus = '';
    public string $transitionKolName = '';
    public string $transitionRateLabel = '';
    public string $transitionNote = '';

    public array $pipelineStages = [
        'contacted' => [
            'label' => 'Outreach / Contacted',
            'badge' => 'bg-slate-100 text-slate-700 border-slate-300',
            'accent' => 'border-t-slate-400',
            'desc' => 'KOL dalam tahap penjajakan awal',
        ],
        'negotiating' => [
            'label' => 'Negotiation',
            'badge' => 'bg-amber-50 text-amber-700 border-amber-300',
            'accent' => 'border-t-amber-500',
            'desc' => 'Negosiasi rate card & jadwal',
        ],
        'deal_agreed' => [
            'label' => 'Deal Agreed',
            'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-300',
            'accent' => 'border-t-emerald-500',
            'desc' => 'Rate disetujui, siap kirim SoW',
        ],
        'product_sent' => [
            'label' => 'Product Sent',
            'badge' => 'bg-blue-50 text-blue-700 border-blue-300',
            'accent' => 'border-t-blue-500',
            'desc' => 'Produk dikirim ke alamat kreator',
        ],
        'awaiting_draft' => [
            'label' => 'Produksi & Review',
            'badge' => 'bg-purple-50 text-purple-700 border-purple-300',
            'accent' => 'border-t-purple-500',
            'desc' => 'Menunggu draft, revisi, & review tim',
        ],
        'completed' => [
            'label' => 'Completed / Selesai',
            'badge' => 'bg-teal-50 text-teal-700 border-teal-300',
            'accent' => 'border-t-teal-500',
            'desc' => 'Deliverables disetujui atau sudah tayang',
        ],
    ];

    /**
     * Complete set of valid deal statuses (including non-column states such as
     * 'revision_requested' displayed inside 'awaiting_draft', and 'rejected'
     * displayed in the Rejected toggle/drawer).
     *
     * @var array<string, string>
     */
    public const ALL_STATUS_OPTIONS = [
        'contacted' => 'Outreach / Contacted',
        'negotiating' => 'Negotiation',
        'deal_agreed' => 'Deal Agreed',
        'product_sent' => 'Product Sent',
        'awaiting_draft' => 'Produksi & Review',
        'revision_requested' => 'Revision / Perbaikan',
        'completed' => 'Completed / Selesai',
        'rejected' => 'Rejected / Dibatalkan',
    ];

    /**
     * Linear 6-stage Kanban navigation:
     * - 'revision_requested' lives inside the 'awaiting_draft' column, so its
     *   prev/next arrows step to 'product_sent' / 'completed' just like 'awaiting_draft'.
     * - 'rejected' is an exit state outside the main board.
     *
     * @var array<string, array{prev: ?string, next: ?string}>
     */
    public const STAGE_NAVIGATION = [
        'contacted' => ['prev' => null, 'next' => 'negotiating'],
        'negotiating' => ['prev' => 'contacted', 'next' => 'deal_agreed'],
        'deal_agreed' => ['prev' => 'negotiating', 'next' => 'product_sent'],
        'product_sent' => ['prev' => 'deal_agreed', 'next' => 'awaiting_draft'],
        'awaiting_draft' => ['prev' => 'product_sent', 'next' => 'completed'],
        'revision_requested' => ['prev' => 'product_sent', 'next' => 'completed'],
        'completed' => ['prev' => 'awaiting_draft', 'next' => null],
        'rejected' => ['prev' => null, 'next' => null],
    ];

    /** @var array<int, string> */
    public const CRUCIAL_STAGES = ['deal_agreed', 'completed', 'rejected'];

    public function mount(): void
    {
        if (empty($this->campaignId)) {
            $latest = Campaign::where('status', 'active')->latest()->first() 
                ?? Campaign::latest()->first();
            if ($latest) {
                $this->campaignId = $latest->id;
            }
        }

        if (request()->boolean('openRecommendation') && $this->campaignId) {
            $this->openRecommendationModal();
        }
    }

    public function openRecommendationModal(): void
    {
        if (empty($this->campaignId)) {
            $this->error('Pilih kampanye terlebih dahulu.');
            return;
        }

        $campaign = Campaign::find($this->campaignId);
        if ($campaign?->isLocked()) {
            $this->error('Campaign sudah berstatus Selesai dan terkunci.');
            return;
        }

        if ($campaign) {
            $allocated = (float) $campaign->campaignKols()
                ->whereNotIn('deal_status', ['rejected'])
                ->sum('agreed_rate');
            $remaining = max(0, (float) $campaign->budget - $allocated);
            $this->filterBudgetCap = $remaining > 0 ? number_format($remaining, 0, ',', '.') : '';
        }

        $this->filterPlatforms = [];
        $this->filterTiers = [];
        $this->filterMaxBundle = 5;

        $this->showRecommendationModal = true;
        $this->isGenerating = true;
        $this->recommendationResult = null;
        $this->selectedKolIds = [];
        $this->customRates = [];
        $this->autoCreateTasks = false;
    }

    public function generateRecommendation(): void
    {
        $campaign = Campaign::find($this->campaignId);
        if (!$campaign) {
            $this->error('Kampanye tidak ditemukan.');
            return;
        }

        $this->isGenerating = true;
        try {
            $cleanBudget = preg_replace('/[^\d]/', '', (string) $this->filterBudgetCap);
            $numericBudget = $cleanBudget !== '' ? (float) $cleanBudget : null;

            $service = app(KolRecommendationService::class);
            $this->recommendationResult = $service->getRecommendations($campaign, [
                'platform' => $this->filterPlatforms,
                'tier' => $this->filterTiers,
                'budget_cap' => $numericBudget,
                'max_bundle' => $this->filterMaxBundle,
            ]);

            // Populate default editable rate per candidate (formatted IDR)
            $this->customRates = collect($this->recommendationResult['candidates'] ?? [])
                ->mapWithKeys(function ($c) {
                    $rate = (float) ($c['effective_metrics']['rate_card'] ?? $c['kol']->rate_card ?? 0);
                    return [$c['kol']->id => $rate > 0 ? number_format($rate, 0, ',', '.') : '0'];
                })
                ->all();

            // Auto-select candidates in the recommended bundle
            $bundleIds = collect($this->recommendationResult['bundle'] ?? [])
                ->pluck('kol.id')
                ->filter()
                ->all();
            $this->selectedKolIds = $bundleIds;
        } finally {
            $this->isGenerating = false;
        }
    }

    protected function parseCleanRupiah(mixed $raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            return (float) $raw;
        }
        $cleaned = preg_replace('/[^\d]/', '', (string) $raw);
        return $cleaned !== '' ? (float) $cleaned : null;
    }

    #[Computed]
    public function selectedMetrics(): array
    {
        $candidates = $this->recommendationResult['candidates'] ?? [];
        $availableBudget = (float) ($this->recommendationResult['metrics']['available_budget'] ?? 0);

        $selected = collect($candidates)
            ->filter(fn ($c) => in_array($c['kol']->id, $this->selectedKolIds, true));

        $totalViews = (int) $selected->sum(fn ($c) => (int) ($c['effective_metrics']['avg_views'] ?? 0));
        $totalCost = (float) $selected->sum(function ($c) {
            $kolId = $c['kol']->id;
            if (array_key_exists($kolId, $this->customRates)) {
                $parsed = $this->parseCleanRupiah($this->customRates[$kolId]);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
            return (float) ($c['effective_metrics']['rate_card'] ?? $c['kol']->rate_card ?? 0);
        });

        $remainingBudget = $availableBudget - $totalCost;
        $bundleCpm = $totalViews > 0 ? round(($totalCost / $totalViews) * 1000, 2) : 0.0;

        return [
            'count' => $selected->count(),
            'total_views' => $totalViews,
            'total_cost' => $totalCost,
            'available_budget' => $availableBudget,
            'remaining_budget' => $remainingBudget,
            'bundle_cpm' => $bundleCpm,
        ];
    }

    public function toggleSelectKol(string $kolId): void
    {
        if (in_array($kolId, $this->selectedKolIds)) {
            $this->selectedKolIds = array_values(array_diff($this->selectedKolIds, [$kolId]));
        } else {
            $this->selectedKolIds[] = $kolId;
        }
    }

    public function selectAllRecommended(): void
    {
        if (!empty($this->recommendationResult['candidates'])) {
            $this->selectedKolIds = collect($this->recommendationResult['candidates'])
                ->pluck('kol.id')
                ->filter()
                ->all();
        }
    }

    public function unselectAllRecommended(): void
    {
        $this->selectedKolIds = [];
    }

    public function assignSelectedToPipeline(): void
    {
        if (empty($this->selectedKolIds)) {
            $this->warning('Pilih minimal 1 KOL untuk ditugaskan.');
            return;
        }

        $campaign = Campaign::find($this->campaignId);
        if (!$campaign) {
            $this->error('Kampanye tidak valid.');
            return;
        }
        if ($campaign->isLocked()) {
            $this->error('Campaign sudah berstatus Selesai dan terkunci.');
            return;
        }

        $effectiveRates = collect($this->recommendationResult['candidates'] ?? [])
            ->mapWithKeys(fn ($c) => [
                $c['kol']->id => (float) ($c['effective_metrics']['rate_card'] ?? $c['kol']->rate_card),
            ])
            ->all();

        $aiRationale = $this->recommendationResult['ai_rationale'] ?? [];
        $creativeAngle = $aiRationale['creative_angle'] ?? null;
        $roleMap = $aiRationale['roles'] ?? [];
        $selectedFilterPlatforms = array_values(array_filter(array_map(
            fn ($p) => mb_strtolower(trim((string) $p)),
            $this->filterPlatforms
        )));

        $kols = Kol::with('socials')->whereIn('id', $this->selectedKolIds)->get();
        $assignedCount = 0;
        $createdTasksCount = 0;

        DB::transaction(function () use (
            $kols,
            $campaign,
            $effectiveRates,
            $selectedFilterPlatforms,
            $roleMap,
            $creativeAngle,
            &$assignedCount,
            &$createdTasksCount
        ) {
            foreach ($kols as $kol) {
                $customRate = array_key_exists($kol->id, $this->customRates)
                    ? $this->parseCleanRupiah($this->customRates[$kol->id])
                    : null;
                $agreedRate = $customRate ?? ($effectiveRates[$kol->id] ?? (float) $kol->rate_card);

                $deal = CampaignKol::updateOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'kol_id' => $kol->id,
                    ],
                    [
                        'deal_status' => 'contacted',
                        'agreed_rate' => $agreedRate,
                    ]
                );
                $assignedCount++;

                if ($this->autoCreateTasks) {
                    $kolPlatforms = $kol->socials
                        ->pluck('platform')
                        ->map(fn ($p) => mb_strtolower((string) $p))
                        ->unique()
                        ->values()
                        ->all();

                    if (!empty($selectedFilterPlatforms)) {
                        $targetPlatforms = array_values(array_intersect($selectedFilterPlatforms, $kolPlatforms));
                        if (empty($targetPlatforms)) {
                            $targetPlatforms = [$selectedFilterPlatforms[0]];
                        }
                    } else {
                        $targetPlatforms = !empty($kolPlatforms) ? [$kolPlatforms[0]] : ['tiktok'];
                    }

                    $nextNumber = ((int) $deal->tasks()->max('task_number')) + 1;
                    $roleTitle = $roleMap[$kol->id]['title'] ?? null;

                    foreach ($targetPlatforms as $plat) {
                        $hasExistingPlatformTask = $deal->tasks()
                            ->where('platform', $plat)
                            ->where('status', '!=', 'cancelled')
                            ->exists();

                        if ($hasExistingPlatformTask) {
                            continue;
                        }

                        $contentType = match ($plat) {
                            'instagram' => 'reels',
                            'youtube' => 'youtube_shorts',
                            default => 'tiktok_video',
                        };

                        CampaignTask::create([
                            'campaign_kol_id' => $deal->id,
                            'task_number' => $nextNumber++,
                            'platform' => $plat,
                            'content_type' => $contentType,
                            'title' => ucfirst($plat) . ' — ' . ($roleTitle ?: $kol->name),
                            'creative_concept' => $creativeAngle,
                            'status' => 'pending_draft',
                        ]);
                        $createdTasksCount++;
                    }
                }
            }
        });

        $this->showRecommendationModal = false;
        $this->recommendationResult = null;
        $this->selectedKolIds = [];
        $this->customRates = [];
        $this->autoCreateTasks = false;

        $msg = "Berhasil menugaskan {$assignedCount} KOL ke Deal Pipeline (tahap Outreach/Contacted)";
        if ($createdTasksCount > 0) {
            $msg .= " beserta {$createdTasksCount} draft task VT awal.";
        } else {
            $msg .= '.';
        }
        $this->success($msg);
    }

    public function requestTransition(string $dealId, string $targetStatus): void
    {
        if (! in_array($targetStatus, self::CRUCIAL_STAGES, true)) {
            $this->updateDealStatus($dealId, $targetStatus);
            return;
        }

        $deal = CampaignKol::with(['kol', 'campaign', 'tasks.submissions'])->find($dealId);
        if (! $deal) {
            $this->error('Data deal tidak ditemukan.');
            return;
        }
        if ($deal->campaign?->isLocked()) {
            $this->error('Campaign sudah Selesai dan terkunci. Tahapan deal tidak dapat diubah.');
            return;
        }

        if ($guardError = $this->validateStageTransition($deal, $targetStatus)) {
            $this->error($guardError);
            return;
        }

        $rate = (float) ($deal->agreed_rate ?? 0);
        $this->transitionDealId = $deal->id;
        $this->transitionTargetStatus = $targetStatus;
        $this->transitionKolName = $deal->kol?->name ?? 'KOL';
        $this->transitionRateLabel = $rate > 0 ? 'Rp ' . number_format($rate, 0, ',', '.') : 'Belum ditentukan';
        $this->transitionNote = match ($targetStatus) {
            'deal_agreed' => 'Memindahkan ke Deal Agreed akan mengunci Agreed Rate ke dalam Committed Budget dan menyiapkan task deliverables.',
            'completed' => 'Pastikan seluruh video/deliverables untuk KOL ini sudah disetujui atau tayang.',
            'rejected' => 'KOL akan dipindahkan ke kolom Rejected / Cancelled dan dikeluarkan dari perhitungan Committed Budget.',
            default => '',
        };
        $this->showTransitionModal = true;
    }

    public function confirmTransition(): void
    {
        if (! $this->transitionDealId || $this->transitionTargetStatus === '') {
            $this->showTransitionModal = false;
            return;
        }

        $dealId = $this->transitionDealId;
        $target = $this->transitionTargetStatus;
        $this->reset(['showTransitionModal', 'transitionDealId', 'transitionTargetStatus', 'transitionKolName', 'transitionRateLabel', 'transitionNote']);

        $this->updateDealStatus($dealId, $target);
    }

    public function updateDealStatus(string $dealId, string $newStatus): void
    {
        if (! array_key_exists($newStatus, self::ALL_STATUS_OPTIONS)) {
            $this->error('Tahapan deal tidak valid.');
            return;
        }

        $deal = CampaignKol::with(['kol', 'campaign', 'tasks.submissions'])->find($dealId);
        if (!$deal) {
            $this->error('Data deal tidak ditemukan.');
            return;
        }
        if ($deal->campaign?->isLocked()) {
            $this->error('Campaign sudah Selesai dan terkunci. Tahapan deal tidak dapat diubah.');
            return;
        }

        if ($guardError = $this->validateStageTransition($deal, $newStatus)) {
            $this->error($guardError);
            return;
        }

        $deal->update(['deal_status' => $newStatus]);
        if (in_array($newStatus, ['deal_agreed', 'product_sent', 'awaiting_draft', 'revision_requested', 'completed'], true)) {
            $deal->ensureDefaultTask();
        }
        $statusLabel = self::ALL_STATUS_OPTIONS[$newStatus] ?? $newStatus;
        $this->success("Status KOL {$deal->kol->name} dipindahkan ke '{$statusLabel}'.");
    }

    public function restoreDeal(string $dealId): void
    {
        $this->updateDealStatus($dealId, 'negotiating');
    }

    /**
     * Validate business prerequisites before moving a deal into a downstream stage.
     */
    protected function validateStageTransition(CampaignKol $deal, string $targetStatus, ?float $overrideRate = null): ?string
    {
        $rate = $overrideRate !== null ? $overrideRate : (float) ($deal->agreed_rate ?? 0);
        $activeTasks = $deal->tasks->where('status', '!=', 'cancelled');

        if ($targetStatus === 'deal_agreed' && $rate <= 0) {
            return 'Tetapkan Agreed Rate (> Rp 0) terlebih dahulu melalui Edit Deal sebelum masuk ke tahap Deal Agreed.';
        }

        if ($targetStatus === 'product_sent') {
            if ($rate <= 0) {
                return 'Agreed Rate harus lebih dari Rp 0 sebelum mengirim produk.';
            }
            if ($activeTasks->isEmpty()) {
                return 'Deal belum memiliki task aktif. Buka Kelola Task (VT) terlebih dahulu.';
            }
        }

        if (in_array($targetStatus, ['awaiting_draft', 'revision_requested'], true)) {
            if ($rate <= 0) {
                return 'Agreed Rate harus ditetapkan (> Rp 0) sebelum masuk ke Produksi & Review.';
            }
            if ($activeTasks->isEmpty()) {
                return 'Deal belum memiliki task aktif. Buka Kelola Task (VT) terlebih dahulu.';
            }

            $hasConfiguredTask = $activeTasks->contains(function ($task) use ($activeTasks) {
                return filled($task->due_date)
                    || filled($task->brief_notes)
                    || filled($task->creative_concept)
                    || $activeTasks->count() > 1
                    || $task->title !== 'VT #1 - Konten Utama';
            });

            if (! $hasConfiguredTask) {
                return 'Konfigurasikan Task Konten terlebih dahulu (isi Target Posting, Konsep Kreatif, atau Catatan Brief di Kelola Task) sebelum masuk ke Produksi & Review.';
            }

            if ($deal->sow_sent_at === null) {
                return 'Kirim SoW kepada KOL terlebih dahulu (melalui SoW & Broadcast) sebelum masuk ke tahap Produksi & Review.';
            }
        }

        if ($targetStatus === 'completed') {
            if ($activeTasks->isEmpty()) {
                return 'Deal tidak memiliki task aktif untuk diselesaikan.';
            }

            $allApprovedOrLive = $activeTasks->every(function ($task) {
                if (in_array($task->status, ['published', 'completed'], true)) {
                    return true;
                }

                return $task->submissions->contains(
                    fn ($sub) => in_array($sub->status, ['approved', 'published'], true)
                );
            });

            if (! $allApprovedOrLive) {
                return 'Belum semua task aktif disetujui atau tayang. Pastikan seluruh video draft di Video Review berstatus Approved / Published sebelum menandai deal Selesai.';
            }
        }

        return null;
    }

    public function openEditDeal(string $dealId): void
    {
        $deal = CampaignKol::with(['kol', 'campaign'])->findOrFail($dealId);
        if ($deal->campaign?->isLocked()) {
            $this->error('Campaign sudah Selesai dan terkunci. Data deal tidak dapat diedit.');
            return;
        }
        $this->editingDealId = $deal->id;
        $this->editDealStatus = $deal->deal_status ?: 'contacted';
        $this->editAgreedRate = $deal->agreed_rate ? number_format((float) $deal->agreed_rate, 0, ',', '.') : '';
        $this->editKolName = $deal->kol->name;
        $this->editCampaignName = $deal->campaign->name;
        $this->showEditModal = true;
    }

    public function saveDeal(): void
    {
        $this->validate([
            'editDealStatus' => 'required|string|in:contacted,negotiating,deal_agreed,product_sent,awaiting_draft,revision_requested,completed,rejected',
            'editAgreedRate' => 'nullable|string',
        ]);

        $deal = CampaignKol::with(['campaign', 'tasks.submissions'])->findOrFail($this->editingDealId);
        if ($deal->campaign?->isLocked()) {
            $this->error('Campaign sudah Selesai dan terkunci.');
            $this->showEditModal = false;
            return;
        }
        $cleanRate = preg_replace('/[^\d]/', '', (string) $this->editAgreedRate);
        $numericRate = $cleanRate !== '' ? (float) $cleanRate : null;

        if ($this->editDealStatus !== $deal->deal_status) {
            if ($guardError = $this->validateStageTransition($deal, $this->editDealStatus, $numericRate)) {
                $this->addError('editDealStatus', $guardError);
                $this->error($guardError);
                return;
            }
        }

        $isCommittedStage = in_array($this->editDealStatus, ['deal_agreed', 'product_sent', 'awaiting_draft', 'revision_requested', 'completed'], true);
        $activeTasksBudget = (float) $deal->tasks->where('status', '!=', 'cancelled')->sum('budget');

        if ($isCommittedStage && $numericRate !== null && $numericRate > 0 && $activeTasksBudget > ($numericRate + 0.01)) {
            $this->addError(
                'editAgreedRate',
                'Agreed Rate (Rp ' . number_format($numericRate, 0, ',', '.') . ') lebih kecil dari total budget task aktif (Rp ' . number_format($activeTasksBudget, 0, ',', '.') . '). Sesuaikan budget task terlebih dahulu.'
            );
            return;
        }

        $deal->update([
            'deal_status' => $this->editDealStatus,
            'agreed_rate' => $numericRate,
        ]);

        if ($isCommittedStage) {
            $deal->ensureDefaultTask();
        }

        $this->showEditModal = false;
        $this->success("Deal untuk {$this->editKolName} berhasil diperbarui.");
    }

    public function confirmRemoveDeal(): void
    {
        $this->showEditModal = false;
        $this->showDeleteModal = true;
    }

    public function removeDeal(?string $dealId = null): void
    {
        $targetId = $dealId ?: $this->editingDealId;
        if (!$targetId) {
            return;
        }

        $deal = CampaignKol::with(['kol', 'campaign'])->findOrFail($targetId);
        if ($deal->campaign?->isLocked()) {
            $this->error('Campaign sudah Selesai dan terkunci.');
            $this->showDeleteModal = false;
            $this->showEditModal = false;
            return;
        }
        $kolName = $deal->kol->name;
        $deal->delete();

        $this->showDeleteModal = false;
        $this->showEditModal = false;
        $this->editingDealId = null;

        $this->success("KOL {$kolName} berhasil dihapus dari pipeline kampanye ini.");
    }

    public function render()
    {
        $campaigns = Campaign::orderByDesc('created_at')->get();
        $currentCampaign = $campaigns->firstWhere('id', $this->campaignId);

        $dealsQuery = CampaignKol::query()
            ->with(['kol.socials', 'kol.personas', 'kol.products', 'campaign', 'tasks'])
            ->withCount('submissions')
            ->when($this->campaignId, fn($q) => $q->where('campaign_id', $this->campaignId));

        if (!empty($this->search)) {
            $searchTerm = '%' . mb_strtolower(trim($this->search)) . '%';
            $dealsQuery->whereHas('kol', function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(name) LIKE ?', [$searchTerm])
                  ->orWhereRaw('LOWER(COALESCE(real_name, \'\')) LIKE ?', [$searchTerm]);
            });
        }

        $allDeals = $dealsQuery->get();

        // Group into 6 linear pipeline columns (revision_requested displays inside awaiting_draft)
        $columns = [];
        foreach (array_keys($this->pipelineStages) as $stageKey) {
            $columns[$stageKey] = $allDeals->filter(function ($deal) use ($stageKey) {
                $normalized = match ($deal->deal_status) {
                    'prospecting' => 'contacted',
                    'confirmed' => 'deal_agreed',
                    'revision_requested' => 'awaiting_draft',
                    default => $deal->deal_status ?: 'contacted',
                };
                return $normalized === $stageKey;
            });
        }

        $rejectedDeals = $allDeals->filter(fn($d) => $d->deal_status === 'rejected')->values();

        // Metrics
        $totalDeals = $allDeals->count();
        $committedStages = ['deal_agreed', 'product_sent', 'awaiting_draft', 'revision_requested', 'completed', 'confirmed'];
        $dealAgreedCount = ($columns['deal_agreed'] ?? collect())->count()
            + ($columns['product_sent'] ?? collect())->count()
            + ($columns['awaiting_draft'] ?? collect())->count()
            + ($columns['completed'] ?? collect())->count();

        $committedBudget = $allDeals
            ->filter(fn($d) => in_array($d->deal_status, $committedStages, true))
            ->sum(fn($d) => (float) $d->agreed_rate);

        $conversionRate = $totalDeals > 0 ? round(($dealAgreedCount / $totalDeals) * 100, 1) : 0;

        return view('livewire.campaigns.pipeline', [
            'campaigns' => $campaigns,
            'currentCampaign' => $currentCampaign,
            'columns' => $columns,
            'rejectedDeals' => $rejectedDeals,
            'allStatusOptions' => self::ALL_STATUS_OPTIONS,
            'totalDeals' => $totalDeals,
            'dealAgreedCount' => $dealAgreedCount,
            'committedBudget' => $committedBudget,
            'conversionRate' => $conversionRate,
        ])->layout('layouts.app');
    }
}
