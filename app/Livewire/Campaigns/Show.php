<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use Livewire\Attributes\On;
use Livewire\Component;

class Show extends Component
{
    public string $campaignId;

    #[On('tasks-updated')]
    public function refreshShow(): void
    {
        // Trigger re-render after TaskManagerModal saves
    }

    public function mount(string $campaignId): void
    {
        $this->campaignId = $campaignId;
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
        ])->layout('layouts.app');
    }
}
