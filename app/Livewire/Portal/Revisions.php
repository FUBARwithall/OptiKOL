<?php

namespace App\Livewire\Portal;

use App\Models\Kol;
use App\Models\VideoReview;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Revisions extends Component
{
    use WithPagination;

    public string $resolvedFilter = 'unresolved';

    public function updatingResolvedFilter(): void
    {
        $this->resetPage();
    }

    protected function resolveKol(): ?Kol
    {
        return Auth::user()?->resolveKolProfile();
    }

    public function render()
    {
        $kol = $this->resolveKol();

        $reviews = $kol
            ? VideoReview::with(['submission.campaignKol.campaign', 'submission.campaignTask', 'reviewer'])
                ->whereHas('submission.campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
                ->when($this->resolvedFilter === 'unresolved', fn ($q) => $q->where('is_resolved', false))
                ->when($this->resolvedFilter === 'resolved', fn ($q) => $q->where('is_resolved', true))
                ->latest()
                ->paginate(12)
            : VideoReview::whereRaw('1 = 0')->paginate(12);

        $unresolvedCount = $kol
            ? VideoReview::whereHas('submission.campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
                ->where('is_resolved', false)
                ->count()
            : 0;

        $resolvedCount = $kol
            ? VideoReview::whereHas('submission.campaignKol', fn ($q) => $q->where('kol_id', $kol->id))
                ->where('is_resolved', true)
                ->count()
            : 0;

        return view('livewire.portal.revisions', [
            'kol' => $kol,
            'reviews' => $reviews,
            'unresolvedCount' => $unresolvedCount,
            'resolvedCount' => $resolvedCount,
        ])->layout('layouts.app');
    }
}
