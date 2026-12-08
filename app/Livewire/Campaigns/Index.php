<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class Index extends Component
{
    use WithPagination, Toast;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    #[Url(except: 10)]
    public int $perPage = 10;

    // Modal state
    public bool $showModal = false;
    public ?string $campaignId = null;
    public int $step = 1;

    // Form fields
    public string $name = '';
    public ?string $objective = '';
    public ?string $start_date = null;
    public ?string $end_date = null;
    public $budget = '';
    public $target_views = '';
    public $target_er = '';
    public ?string $sow = '';
    public array $selected_product_ids = [];
    public string $status = 'draft';

    // Modal product search
    public string $productSearch = '';

    // Delete modal state
    public bool $showDeleteModal = false;
    public ?string $deletingCampaignId = null;
    public string $deletingCampaignName = '';
    public int $deletingCampaignKolsCount = 0;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'objective' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'budget' => ['required', 'numeric', 'min:0'],
            'target_views' => ['nullable', 'integer', 'min:0'],
            'target_er' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'sow' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:draft,active,completed,archived'],
            'selected_product_ids' => ['nullable', 'array'],
            'selected_product_ids.*' => ['uuid', 'exists:products,id'],
        ];
    }

    #[Computed]
    public function numericBudget(): float
    {
        $cleaned = preg_replace('/[^\d]/', '', (string)$this->budget);
        return $cleaned !== '' ? (float) $cleaned : 0.0;
    }

    #[Computed]
    public function numericViews(): ?int
    {
        if ($this->target_views === '' || $this->target_views === null) {
            return null;
        }
        $cleaned = preg_replace('/[^\d]/', '', (string)$this->target_views);
        return $cleaned !== '' ? (int) $cleaned : null;
    }

    #[Computed]
    public function targetedCpm(): ?float
    {
        $views = $this->numericViews;
        $budget = $this->numericBudget;

        if ($views && $views > 0 && $budget > 0) {
            return ($budget / $views) * 1000;
        }

        return null;
    }

    #[Computed]
    public function targetedCpv(): ?float
    {
        $views = $this->numericViews;
        $budget = $this->numericBudget;

        if ($views && $views > 0 && $budget > 0) {
            return $budget / $views;
        }

        return null;
    }

    #[Computed]
    public function targetedCpe(): ?float
    {
        $views = $this->numericViews;
        $budget = $this->numericBudget;
        $er = ($this->target_er !== '' && $this->target_er !== null) ? (float) str_replace(',', '.', (string)$this->target_er) : null;

        if ($views && $views > 0 && $budget > 0 && $er && $er > 0) {
            $estimatedEngagements = $views * ($er / 100);
            return $estimatedEngagements > 0 ? ($budget / $estimatedEngagements) : null;
        }

        return null;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->campaignId = null;
        $this->status = 'draft';
        $this->step = 1;
        $this->showModal = true;
    }

    public function openEditModal(string $id): void
    {
        $campaign = Campaign::with('products')->findOrFail($id);
        if ($campaign->isLocked()) {
            $this->error('Campaign berstatus Selesai (Completed) terkunci dan tidak dapat diedit.');
            return;
        }

        $this->campaignId = $campaign->id;
        $this->name = $campaign->name;
        $this->objective = $campaign->objective ?? '';
        $this->start_date = $campaign->start_date?->format('Y-m-d');
        $this->end_date = $campaign->end_date?->format('Y-m-d');
        $this->budget = number_format((float) $campaign->budget, 0, ',', '.');
        $this->target_views = $campaign->target_views ? number_format($campaign->target_views, 0, ',', '.') : '';
        $this->target_er = $campaign->target_er !== null ? (string)(float)$campaign->target_er : '';
        $this->sow = $campaign->sow ?? '';
        $this->status = $campaign->status ?? 'draft';
        $this->selected_product_ids = $campaign->products->pluck('id')->toArray();
        $this->productSearch = '';
        $this->step = 1;

        $this->resetValidation();
        $this->showModal = true;
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            // Validate step 1 fields
            $this->start_date = !empty($this->start_date) ? $this->start_date : null;
            $this->end_date = !empty($this->end_date) ? $this->end_date : null;

            $cleanBudget = (is_int($this->budget) || is_float($this->budget)) ? (float)$this->budget : (float) preg_replace('/[^\d]/', '', (string)$this->budget);
            $cleanViews = ($this->target_views !== '' && $this->target_views !== null)
                ? ((is_int($this->target_views) || is_float($this->target_views)) ? (int)$this->target_views : (int) preg_replace('/[^\d]/', '', (string)$this->target_views))
                : null;
            $cleanEr = ($this->target_er !== '' && $this->target_er !== null) ? (float) str_replace(',', '.', (string)$this->target_er) : null;

            $this->budget = $cleanBudget;
            $this->target_views = $cleanViews;
            $this->target_er = $cleanEr;

            $this->validate([
                'name' => ['required', 'string', 'max:200'],
                'objective' => ['nullable', 'string'],
                'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
                'budget' => ['required', 'numeric', 'min:0'],
                'target_views' => ['nullable', 'integer', 'min:0'],
                'target_er' => ['nullable', 'numeric', 'min:0', 'max:100'],
            ]);

            $this->step = 2;
        } elseif ($this->step === 2) {
            $this->step = 3;
        }
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function save(): void
    {
        // Sanitize string empty to null for nullable fields
        $this->start_date = !empty($this->start_date) ? $this->start_date : null;
        $this->end_date = !empty($this->end_date) ? $this->end_date : null;

        // Clean numeric formatted inputs (e.g. "20.000.000" -> 20000000)
        $cleanBudget = (is_int($this->budget) || is_float($this->budget)) ? (float)$this->budget : (float) preg_replace('/[^\d]/', '', (string)$this->budget);
        $cleanViews = ($this->target_views !== '' && $this->target_views !== null)
            ? ((is_int($this->target_views) || is_float($this->target_views)) ? (int)$this->target_views : (int) preg_replace('/[^\d]/', '', (string)$this->target_views))
            : null;
        $cleanEr = ($this->target_er !== '' && $this->target_er !== null) ? (float) str_replace(',', '.', (string)$this->target_er) : null;

        $this->budget = $cleanBudget;
        $this->target_views = $cleanViews;
        $this->target_er = $cleanEr;

        // If creating new campaign, enforce default status 'draft'
        if (!$this->campaignId) {
            $this->status = 'draft';
        }

        $this->validate();

        if ($this->campaignId) {
            $existing = Campaign::findOrFail($this->campaignId);
            if ($existing->isLocked()) {
                $this->error('Campaign berstatus Selesai (Completed) terkunci dan tidak dapat diubah.');
                $this->showModal = false;
                return;
            }
        }

        DB::transaction(function () {
            $data = [
                'name' => trim($this->name),
                'objective' => trim($this->objective) ?: null,
                'start_date' => $this->start_date,
                'end_date' => $this->end_date,
                'budget' => (float)$this->budget,
                'target_views' => $this->target_views,
                'target_er' => $this->target_er,
                'sow' => trim($this->sow) ?: null,
                'status' => $this->status,
            ];

            if ($this->campaignId) {
                $campaign = Campaign::findOrFail($this->campaignId);
                $campaign->update($data);
                $this->success("Campaign '{$campaign->name}' berhasil diperbarui.");
            } else {
                $data['created_by'] = Auth::id();
                $campaign = Campaign::create($data);
                $this->success("Campaign baru '{$campaign->name}' berhasil dibuat.");
            }

            $campaign->products()->sync($this->selected_product_ids ?? []);
        });

        $this->showModal = false;
        $this->resetForm();
    }

    public function confirmDelete(string $id): void
    {
        $campaign = Campaign::withCount('campaignKols as kols_count')->findOrFail($id);
        if ($campaign->isLocked()) {
            $this->error('Campaign berstatus Selesai (Completed) terkunci dan tidak dapat dihapus.');
            return;
        }

        $this->deletingCampaignId = $campaign->id;
        $this->deletingCampaignName = $campaign->name;
        $this->deletingCampaignKolsCount = $campaign->kols_count;
        $this->showDeleteModal = true;
    }

    public function updateStatus(string $campaignId, string $newStatus): void
    {
        if (!in_array($newStatus, ['draft', 'active', 'completed', 'archived'])) {
            return;
        }

        $campaign = Campaign::findOrFail($campaignId);

        if ($campaign->isLocked() && $newStatus !== 'completed') {
            $this->error('Campaign yang sudah Selesai terkunci. Gunakan aksi "Buka Kunci" (khusus Admin) jika perlu membuka kembali.');
            return;
        }

        $campaign->update(['status' => $newStatus]);

        $labels = [
            'draft' => 'Draft',
            'active' => 'Aktif',
            'completed' => 'Selesai',
            'archived' => 'Diarsipkan',
        ];

        $this->success("Status campaign '{$campaign->name}' diubah menjadi {$labels[$newStatus]}.");
    }

    public function reopenCampaign(string $campaignId): void
    {
        if (Auth::user()?->role !== 'admin') {
            $this->error('Hanya Admin yang dapat membuka kunci campaign yang sudah Selesai.');
            return;
        }

        $campaign = Campaign::findOrFail($campaignId);
        if (! $campaign->isLocked()) {
            return;
        }

        $campaign->update(['status' => 'active']);
        $this->success("Campaign '{$campaign->name}' berhasil dibuka kembali (Aktif).");
    }

    public function delete(): void
    {
        if ($this->deletingCampaignId) {
            $campaign = Campaign::withCount('campaignKols as kols_count')->findOrFail($this->deletingCampaignId);

            if ($campaign->isLocked()) {
                $this->error('Campaign berstatus Selesai (Completed) terkunci dan tidak dapat dihapus.');
                $this->showDeleteModal = false;
                return;
            }

            if ($campaign->kols_count > 0) {
                $this->error('Campaign yang sudah memiliki KOL tidak dapat dihapus. Silakan ubah status menjadi Archived.');
                $this->showDeleteModal = false;
                return;
            }

            $name = $campaign->name;
            $campaign->delete();
            $this->success("Campaign '{$name}' berhasil dihapus.");
        }

        $this->showDeleteModal = false;
        $this->deletingCampaignId = null;
        $this->deletingCampaignName = '';
        $this->deletingCampaignKolsCount = 0;
    }

    private function resetForm(): void
    {
        $this->reset([
            'campaignId',
            'step',
            'name',
            'objective',
            'start_date',
            'end_date',
            'budget',
            'target_views',
            'target_er',
            'sow',
            'selected_product_ids',
            'status',
            'productSearch',
        ]);
        $this->budget = '';
        $this->target_views = '';
        $this->target_er = '';
        $this->status = 'draft';
        $this->step = 1;
        $this->resetValidation();
    }

    public function render()
    {
        $campaigns = Campaign::query()
            ->with(['products:id,name,sku'])
            ->withCount('campaignKols as kols_count')
            ->withSum('campaignKols as allocated_budget', 'agreed_rate')
            ->search($this->search)
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()
            ->paginate($this->perPage);

        // KPI Stats
        $totalCampaigns = Campaign::count();
        $activeCampaigns = Campaign::where('status', 'active')->count();
        $totalBudget = (float) Campaign::sum('budget');
        $totalAllocated = (float) CampaignKol::sum('agreed_rate');

        // Products for modal selection with search
        $availableProducts = Product::query()
            ->where(function ($q) {
                $q->where('is_active', true)
                  ->orWhereIn('id', $this->selected_product_ids);
            })
            ->when(!empty($this->productSearch), function ($q) {
                $term = '%' . mb_strtolower(trim($this->productSearch)) . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw('LOWER(name) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(sku, \'\')) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(category, \'\')) LIKE ?', [$term]);
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);

        return view('livewire.campaigns.index', [
            'campaigns' => $campaigns,
            'totalCampaigns' => $totalCampaigns,
            'activeCampaigns' => $activeCampaigns,
            'totalBudget' => $totalBudget,
            'totalAllocated' => $totalAllocated,
            'availableProducts' => $availableProducts,
        ])->layout('layouts.app');
    }
}
