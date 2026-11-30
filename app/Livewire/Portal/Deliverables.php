<?php

namespace App\Livewire\Portal;

use App\Models\CampaignKol;
use App\Models\Kol;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Mary\Traits\Toast;

class Deliverables extends Component
{
    use Toast;

    public string $search = '';
    public string $statusFilter = 'all';

    // Modal detail SoW & Produk
    public bool $showSowModal = false;
    public string $sowCampaignName = '';
    public string $sowText = '';
    public string $sowStatusLabel = '';
    public string $sowPeriod = '';
    public string $sowObjective = '';
    public string $sowAgreedRate = '';
    public string $sowShipmentStatus = '';
    public array $sowProducts = [];
    public array $sowTasks = [];

    public function openSowModal(string $campaignKolId): void
    {
        $kol = $this->resolveKol();
        if (! $kol) {
            return;
        }

        $deal = CampaignKol::with(['campaign.products', 'tasks'])
            ->where('kol_id', $kol->id)
            ->findOrFail($campaignKolId);

        $camp = $deal->campaign;
        $this->sowCampaignName = $camp?->name ?? 'Kampanye Torch';
        $this->sowText = $deal->sow_content ?: ($camp?->sow ?: 'Belum ada rincian SoW tertulis. Silakan hubungi PIC KOL Specialist Torch.');
        $this->sowStatusLabel = strtoupper(str_replace('_', ' ', $deal->deal_status ?: 'contacted'));
        $this->sowPeriod = ($camp?->start_date && $camp?->end_date)
            ? $camp->start_date->format('d M Y') . ' – ' . $camp->end_date->format('d M Y')
            : 'Jadwal fleksibel / belum ditetapkan';
        $this->sowObjective = (string) ($camp?->objective ?? '');
        $this->sowAgreedRate = 'Rp ' . number_format((float) ($deal->agreed_rate ?? $kol->rate_card ?? 0), 0, ',', '.');
        $this->sowShipmentStatus = match ($deal->deal_status) {
            'product_sent' => 'Produk telah dikirim ke alamat Anda',
            'awaiting_draft' => 'Produk dikirim · Menunggu draf video',
            'deal_agreed', 'confirmed' => 'Deal disepakati · Persiapan pengiriman produk',
            'rejected' => 'Kerja sama dibatalkan',
            default => 'Tahap penjajakan / negosiasi',
        };
        $this->sowProducts = $camp
            ? $camp->products->map(fn ($p) => [
                'name' => $p->name,
                'category' => $p->category,
                'sku' => $p->sku,
                'price' => $p->price !== null ? 'Rp ' . number_format((float) $p->price, 0, ',', '.') : null,
                'description' => $p->description,
            ])->values()->all()
            : [];

        $this->sowTasks = $deal->tasks
            ->where('status', '!=', 'cancelled')
            ->map(fn ($t) => [
                'number' => $t->task_number,
                'title' => $t->title,
                'platform' => strtoupper($t->platform),
                'content_type' => $t->contentTypeLabel(),
                'due_date' => $t->due_date?->format('d M Y') ?? 'Fleksibel',
                'concept' => $t->creative_concept,
                'brief' => $t->brief_notes,
            ])->values()->all();

        $this->showSowModal = true;
    }

    protected function resolveKol(): ?Kol
    {
        return Auth::user()?->resolveKolProfile();
    }

    public function render()
    {
        $kol = $this->resolveKol();

        $deals = collect();
        $agreedDealsCount = 0;
        $totalAgreedValue = 0.0;
        $approvedDealsCount = 0;
        $publishedDealsCount = 0;

        if ($kol) {
            $allDeals = CampaignKol::with(['submissions', 'contents'])
                ->where('kol_id', $kol->id)
                ->get();

            $agreedDeals = $allDeals->filter(
                fn ($d) => in_array($d->deal_status, ['deal_agreed', 'confirmed', 'product_sent', 'awaiting_draft'])
            );
            $agreedDealsCount = $agreedDeals->count();
            $totalAgreedValue = (float) $agreedDeals->sum(
                fn ($d) => (float) ($d->agreed_rate ?? $kol->rate_card ?? 0)
            );
            $approvedDealsCount = $allDeals->filter(
                fn ($d) => $d->submissions->whereIn('status', ['approved', 'published'])->isNotEmpty() || $d->contents->isNotEmpty()
            )->count();
            $publishedDealsCount = $allDeals->filter(
                fn ($d) => $d->submissions->contains('status', 'published') || $d->contents->isNotEmpty()
            )->count();

            $deals = CampaignKol::with(['campaign.products', 'tasks.submissions', 'tasks.contents', 'submissions.reviews', 'contents'])
                ->where('kol_id', $kol->id)
                ->when($this->statusFilter !== 'all', fn ($q) => $q->where('deal_status', $this->statusFilter))
                ->when($this->search !== '', function ($q) {
                    $term = '%' . mb_strtolower(trim($this->search)) . '%';
                    $q->whereHas('campaign', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$term]));
                })
                ->latest()
                ->get();
        }

        return view('livewire.portal.deliverables', [
            'kol' => $kol,
            'deals' => $deals,
            'agreedDealsCount' => $agreedDealsCount,
            'totalAgreedValue' => $totalAgreedValue,
            'approvedDealsCount' => $approvedDealsCount,
            'publishedDealsCount' => $publishedDealsCount,
        ])->layout('layouts.app');
    }
}
