<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use Livewire\Component;
use Mary\Traits\Toast;

class Show extends Component
{
    use Toast;

    public string $campaignId;

    // Edit modal state
    public bool $showEditModal = false;
    public string $editName = '';
    public ?string $editObjective = '';
    public ?string $editStartDate = null;
    public ?string $editEndDate = null;
    public $editBudget = '';
    public $editTargetViews = '';
    public $editTargetEr = '';
    public ?string $editSow = '';
    public string $editStatus = 'draft';
    public array $editProductIds = [];

    #[On('tasks-updated')]
    public function refreshShow(): void
    {
        // Trigger re-render after TaskManagerModal saves
    }

    public function mount(string $campaignId): void
    {
        $this->campaignId = $campaignId;
    }

    public function openEditModal(): void
    {
        $campaign = Campaign::with('products')->findOrFail($this->campaignId);
        if ($campaign->isLocked()) {
            $this->error('Campaign berstatus Selesai (Completed) terkunci dan tidak dapat diedit.');
            return;
        }

        $this->editName = $campaign->name;
        $this->editObjective = $campaign->objective ?? '';
        $this->editStartDate = $campaign->start_date?->format('Y-m-d');
        $this->editEndDate = $campaign->end_date?->format('Y-m-d');
        $this->editBudget = number_format((float) $campaign->budget, 0, ',', '.');
        $this->editTargetViews = $campaign->target_views ? number_format($campaign->target_views, 0, ',', '.') : '';
        $this->editTargetEr = $campaign->target_er !== null ? (string) (float) $campaign->target_er : '';
        $this->editSow = $campaign->sow ?? '';
        $this->editStatus = $campaign->status ?? 'draft';
        $this->editProductIds = $campaign->products->pluck('id')->all();

        $this->resetValidation();
        $this->showEditModal = true;
    }

    public function saveCampaign(): void
    {
        $campaign = Campaign::findOrFail($this->campaignId);
        if ($campaign->isLocked()) {
            $this->error('Campaign berstatus Selesai (Completed) terkunci dan tidak dapat diubah.');
            $this->showEditModal = false;
            return;
        }

        $this->editStartDate = !empty($this->editStartDate) ? $this->editStartDate : null;
        $this->editEndDate = !empty($this->editEndDate) ? $this->editEndDate : null;

        $cleanBudget = (is_int($this->editBudget) || is_float($this->editBudget))
            ? (float) $this->editBudget
            : (float) preg_replace('/[^\d]/', '', (string) $this->editBudget);
        $cleanViews = ($this->editTargetViews !== '' && $this->editTargetViews !== null)
            ? ((is_int($this->editTargetViews) || is_float($this->editTargetViews))
                ? (int) $this->editTargetViews
                : (int) preg_replace('/[^\d]/', '', (string) $this->editTargetViews))
            : null;
        $cleanEr = ($this->editTargetEr !== '' && $this->editTargetEr !== null)
            ? (float) str_replace(',', '.', (string) $this->editTargetEr)
            : null;

        $this->editBudget = $cleanBudget;
        $this->editTargetViews = $cleanViews;
        $this->editTargetEr = $cleanEr;

        $this->validate([
            'editName' => ['required', 'string', 'max:200'],
            'editObjective' => ['nullable', 'string'],
            'editStartDate' => ['nullable', 'date'],
            'editEndDate' => ['nullable', 'date', 'after_or_equal:editStartDate'],
            'editBudget' => ['required', 'numeric', 'min:0'],
            'editTargetViews' => ['nullable', 'integer', 'min:0'],
            'editTargetEr' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'editSow' => ['nullable', 'string'],
            'editStatus' => ['required', 'string', 'in:draft,active,completed,archived'],
            'editProductIds' => ['nullable', 'array'],
            'editProductIds.*' => ['uuid', 'exists:products,id'],
        ]);

        DB::transaction(function () use ($campaign) {
            $campaign->update([
                'name' => trim($this->editName),
                'objective' => trim((string) $this->editObjective) ?: null,
                'start_date' => $this->editStartDate,
                'end_date' => $this->editEndDate,
                'budget' => (float) $this->editBudget,
                'target_views' => $this->editTargetViews,
                'target_er' => $this->editTargetEr,
                'sow' => trim((string) $this->editSow) ?: null,
                'status' => $this->editStatus,
            ]);

            $campaign->products()->sync($this->editProductIds ?? []);
        });

        $this->showEditModal = false;
        $this->success("Campaign '{$campaign->name}' berhasil diperbarui.");
    }

    public function render()
    {
        $campaign = Campaign::with([
            'creator:id,name',
            'products',
            'campaignKols.kol.socials',
            'campaignKols.tasks.submissions',
            'campaignKols.tasks.contents.metrics',
            'campaignKols.tasks.contents.llmEvaluations',
            'campaignKols.submissions',
            'campaignKols.contents.metrics',
            'campaignKols.contents.llmEvaluations',
        ])->findOrFail($this->campaignId);

        $deals = $campaign->campaignKols;
        $budget = (float) $campaign->budget;
        $allocated = (float) $deals->sum(fn ($d) => (float) ($d->agreed_rate ?? 0));
        $utilizationPct = $budget > 0 ? round(($allocated / $budget) * 100, 1) : 0;

        $agreedCount = $deals->filter(
            fn ($d) => in_array($d->deal_status, ['deal_agreed', 'confirmed', 'product_sent', 'awaiting_draft'])
        )->count();

        $contents = $deals->flatMap->contents;
        $metrics = $contents->map(fn ($c) => $c->metrics->sortByDesc('created_at')->first())->filter();

        $actualViews = (int) $metrics->sum('views');
        $avgEr = $metrics->isNotEmpty()
            ? round((float) $metrics->avg('engagement_rate'), 2)
            : null;

        return view('livewire.campaigns.show', [
            'campaign' => $campaign,
            'deals' => $deals,
            'budget' => $budget,
            'allocated' => $allocated,
            'utilizationPct' => $utilizationPct,
            'agreedCount' => $agreedCount,
            'actualViews' => $actualViews,
            'avgEr' => $avgEr,
            'allProducts' => Product::orderBy('name')->get(['id', 'name', 'category']),
        ])->layout('layouts.app');
    }
}
