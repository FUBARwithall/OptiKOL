<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Services\KolRecommendationService;
use Illuminate\Support\Collection;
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
    public bool $isGenerating = false;

    // Recommendation Configuration / Filters
    public string $filterPlatform = 'all';
    public string $filterTier = 'all';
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
            'label' => 'Awaiting Draft',
            'badge' => 'bg-purple-50 text-purple-700 border-purple-300',
            'accent' => 'border-t-purple-500',
            'desc' => 'Menunggu video draft untuk review',
        ],
        'rejected' => [
            'label' => 'Rejected / Cancelled',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-300',
            'accent' => 'border-t-rose-400',
            'desc' => 'Batal atau tidak sepakat',
        ],
    ];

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
            $allocated = (float) $campaign->campaignKols()->sum('agreed_rate');
            $remaining = max(0, (float) $campaign->budget - $allocated);
            $this->filterBudgetCap = $remaining > 0 ? number_format($remaining, 0, ',', '.') : '';
        }

        $this->filterPlatform = 'all';
        $this->filterTier = 'all';
        $this->filterMaxBundle = 5;

        $this->showRecommendationModal = true;
        $this->isGenerating = true;
        $this->recommendationResult = null;
        $this->selectedKolIds = [];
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
                'platform' => $this->filterPlatform,
                'tier' => $this->filterTier,
                'budget_cap' => $numericBudget,
                'max_bundle' => $this->filterMaxBundle,
            ]);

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

        $kols = Kol::whereIn('id', $this->selectedKolIds)->get();
        $assignedCount = 0;

        foreach ($kols as $kol) {
            CampaignKol::updateOrCreate(
                [
                    'campaign_id' => $campaign->id,
                    'kol_id' => $kol->id,
                ],
                [
                    'deal_status' => 'contacted',
                    'agreed_rate' => $kol->rate_card,
                ]
            );
            $assignedCount++;
        }

        $this->showRecommendationModal = false;
        $this->recommendationResult = null;
        $this->selectedKolIds = [];

        $this->success("Berhasil menugaskan {$assignedCount} KOL ke Deal Pipeline (tahap Outreach/Contacted).");
    }

    public function updateDealStatus(string $dealId, string $newStatus): void
    {
        $deal = CampaignKol::with(['kol', 'campaign'])->find($dealId);
        if (!$deal) {
            $this->error('Data deal tidak ditemukan.');
            return;
        }
        if ($deal->campaign?->isLocked()) {
            $this->error('Campaign sudah Selesai dan terkunci. Tahapan deal tidak dapat diubah.');
            return;
        }

        $deal->update(['deal_status' => $newStatus]);
        if (in_array($newStatus, ['deal_agreed', 'product_sent', 'awaiting_draft'], true)) {
            $deal->ensureDefaultTask();
        }
        $statusLabel = $this->pipelineStages[$newStatus]['label'] ?? $newStatus;
        $this->success("Status KOL {$deal->kol->name} dipindahkan ke '{$statusLabel}'.");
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
            'editDealStatus' => 'required|string|in:contacted,negotiating,deal_agreed,product_sent,awaiting_draft,rejected',
            'editAgreedRate' => 'nullable|string',
        ]);

        $deal = CampaignKol::with('campaign')->findOrFail($this->editingDealId);
        if ($deal->campaign?->isLocked()) {
            $this->error('Campaign sudah Selesai dan terkunci.');
            $this->showEditModal = false;
            return;
        }
        $cleanRate = preg_replace('/[^\d]/', '', (string) $this->editAgreedRate);
        $numericRate = $cleanRate !== '' ? (float) $cleanRate : null;

        $deal->update([
            'deal_status' => $this->editDealStatus,
            'agreed_rate' => $numericRate,
        ]);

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
            ->when($this->campaignId, fn($q) => $q->where('campaign_id', $this->campaignId));

        if (!empty($this->search)) {
            $searchTerm = '%' . mb_strtolower(trim($this->search)) . '%';
            $dealsQuery->whereHas('kol', function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(name) LIKE ?', [$searchTerm])
                  ->orWhereRaw('LOWER(COALESCE(real_name, \'\')) LIKE ?', [$searchTerm]);
            });
        }

        $allDeals = $dealsQuery->get();

        // Group into pipeline stages
        $columns = [];
        foreach (array_keys($this->pipelineStages) as $stageKey) {
            $columns[$stageKey] = $allDeals->filter(function ($deal) use ($stageKey) {
                // Map legacy 'prospecting' to 'contacted', 'confirmed' to 'deal_agreed'
                $normalized = match ($deal->deal_status) {
                    'prospecting' => 'contacted',
                    'confirmed' => 'deal_agreed',
                    default => $deal->deal_status ?: 'contacted',
                };
                return $normalized === $stageKey;
            });
        }

        // Metrics
        $totalDeals = $allDeals->count();
        $dealAgreedCount = ($columns['deal_agreed'] ?? collect())->count() 
            + ($columns['product_sent'] ?? collect())->count() 
            + ($columns['awaiting_draft'] ?? collect())->count();
        
        $committedBudget = $allDeals
            ->filter(fn($d) => in_array($d->deal_status, ['deal_agreed', 'product_sent', 'awaiting_draft', 'confirmed']))
            ->sum(fn($d) => (float) $d->agreed_rate);

        $conversionRate = $totalDeals > 0 ? round(($dealAgreedCount / $totalDeals) * 100, 1) : 0;

        return view('livewire.campaigns.pipeline', [
            'campaigns' => $campaigns,
            'currentCampaign' => $currentCampaign,
            'columns' => $columns,
            'totalDeals' => $totalDeals,
            'dealAgreedCount' => $dealAgreedCount,
            'committedBudget' => $committedBudget,
            'conversionRate' => $conversionRate,
        ])->layout('layouts.app');
    }
}
