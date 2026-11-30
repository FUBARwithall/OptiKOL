<?php

namespace App\Livewire\Analytics;

use App\Models\Content;
use App\Models\LlmEvaluation;
use App\Services\Analytics\LlmAuditService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;
use Mary\Traits\Toast;

class LlmAuditIndex extends Component
{
    use WithPagination, Toast;

    public string $search = '';
    public string $platformFilter = 'all';
    public string $sentimentFilter = 'all';

    // Detail Audit Modal
    public bool $showDetailModal = false;
    public ?string $selectedEvaluationId = null;

    // Simulation / Trigger Modal
    public bool $showTriggerModal = false;
    public string $triggerContentId = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'platformFilter' => ['except' => 'all'],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPlatformFilter(): void
    {
        $this->resetPage();
    }

    public function openDetail(string $evaluationId): void
    {
        $this->selectedEvaluationId = $evaluationId;
        $this->showDetailModal = true;
    }

    public function openTriggerModal(): void
    {
        $this->triggerContentId = '';
        $this->showTriggerModal = true;
    }

    public function runLlmAudit(string $contentId): void
    {
        $content = Content::with(['campaignKol.kol', 'metrics'])->find($contentId);
        if (! $content) {
            $this->error('Konten tidak ditemukan.');
            return;
        }

        $result = app(LlmAuditService::class)->evaluateContent($content);

        if ($result['success']) {
            $this->showTriggerModal = false;
            $this->success($result['message']);
        } else {
            $this->error($result['message']);
        }
    }

    public function render()
    {
        $query = LlmEvaluation::query()
            ->with(['content.campaignKol.campaign', 'content.campaignKol.kol', 'content.campaignTask', 'content.metrics'])
            ->when($this->search, function (Builder $q) {
                $q->where(function ($sub) {
                    $sub->whereHas('content.campaignKol.kol', fn($k) => $k->where('name', 'ilike', "%{$this->search}%"))
                        ->orWhereHas('content.campaignKol.campaign', fn($c) => $c->where('name', 'ilike', "%{$this->search}%"))
                        ->orWhere('rehire_narrative', 'ilike', "%{$this->search}%");
                });
            })
            ->when($this->platformFilter !== 'all', function (Builder $q) {
                $q->whereHas('content', fn($c) => $c->where('platform', $this->platformFilter));
            })
            ->latest();

        $evaluations = $query->paginate(10);

        // Active evaluation for detail modal
        $activeEvaluation = $this->selectedEvaluationId
            ? LlmEvaluation::with(['content.campaignKol.campaign', 'content.campaignKol.kol', 'content.campaignTask', 'content.metrics'])->find($this->selectedEvaluationId)
            : null;

        // KPI Metrik
        $totalEvaluated = LlmEvaluation::count();
        $avgBriefCompliance = round((float) LlmEvaluation::avg('brief_compliance_score'), 1);
        $avgRehireScore = round((float) LlmEvaluation::avg('rehire_score'), 1);
        
        // Contents eligible for evaluation
        $eligibleContents = Content::with(['campaignKol.kol', 'campaignKol.campaign', 'campaignTask'])->latest()->get();

        return view('livewire.analytics.llm-audit-index', [
            'evaluations' => $evaluations,
            'activeEvaluation' => $activeEvaluation,
            'totalEvaluated' => $totalEvaluated,
            'avgBriefCompliance' => $avgBriefCompliance,
            'avgRehireScore' => $avgRehireScore,
            'eligibleContents' => $eligibleContents,
        ])->layout('layouts.app');
    }
}
