<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Services\KolChatService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Mary\Traits\Toast;

class Broadcast extends Component
{
    use Toast;

    #[Url(except: '')]
    public string $campaignId = '';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    public array $selectedKols = [];
    public bool $selectAll = false;

    // Template composer
    public string $templateBody = '';
    public ?string $previewDealId = null;

    // Send log status
    public array $dispatchLogs = [];

    public function mount(): void
    {
        if (empty($this->campaignId)) {
            $latest = Campaign::where('status', 'active')->latest()->first() 
                ?? Campaign::latest()->first();
            if ($latest) {
                $this->campaignId = $latest->id;
            }
        }

        $this->templateBody = $this->defaultTemplate();
    }

    protected function defaultTemplate(): string
    {
        return "Halo Kak {kol_name}! 👋\n\nKami dari tim Influencer Relations ingin mengirimkan Scope of Work (SoW) resmi untuk kampanye: *{campaign_name}*.\n\n📦 *Detail Kerjasama & Deliverables ({task_count} Task):*\n• Produk Kampanye: {product_names}\n• Kesepakatan Fee: {agreed_rate}\n• Rincian Task:\n{tasks_summary}\n• Poin Brief: Tampilkan fitur produk unggulan, daya tahan, dan garansi.\n\nMohon konfirmasi jika draf SoW ini sudah sesuai agar kami dapat segera mengatur pengiriman produk. Terima kasih banyak! 🙏\n\nSalam hangat,\nInfluencer Relations Team";
    }

    public function resetTemplate(): void
    {
        $this->templateBody = $this->defaultTemplate();
        $this->info('Template SoW dikembalikan ke draf bawaan.');
    }

    public function updatedCampaignId(): void
    {
        $this->selectedKols = [];
        $this->selectAll = false;
        $this->previewDealId = null;
    }

    public function updatedStatusFilter(): void
    {
        $this->selectAll = false;
    }

    public function clearSelection(): void
    {
        $this->selectedKols = [];
        $this->selectAll = false;
    }

    public function selectPending(): void
    {
        $pendingIds = $this->getDealsQuery()
            ->whereNull('sow_sent_at')
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $this->selectedKols = $pendingIds;
        $this->selectAll = false;
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $deals = $this->getDealsQuery()->get();
            $this->selectedKols = $deals->pluck('id')->map(fn($id) => (string)$id)->toArray();
        } else {
            $this->selectedKols = [];
        }
    }

    protected function getDealsQuery()
    {
        return CampaignKol::query()
            ->with(['kol.products', 'kol.socials', 'campaign.products', 'tasks'])
            ->where('campaign_id', $this->campaignId)
            ->when($this->statusFilter !== 'all', function ($q) {
                $q->where('deal_status', $this->statusFilter);
            });
    }

    public function renderTemplate(CampaignKol $deal): string
    {
        $kol = $deal->kol;
        $campaign = $deal->campaign;
        $deal->loadMissing('tasks');

        // Collect product names from campaign or KOL
        $productNames = $campaign->products->isNotEmpty()
            ? $campaign->products->pluck('name')->implode(', ')
            : ($kol->products->isNotEmpty() ? $kol->products->pluck('name')->implode(', ') : 'Produk Unggulan');

        $agreedRate = $deal->agreed_rate
            ? 'Rp ' . number_format((float) $deal->agreed_rate, 0, ',', '.')
            : ($kol->rate_card > 0 ? 'Rp ' . number_format((float) $kol->rate_card, 0, ',', '.') : 'Sesuai Kesepakatan');

        $activeTasks = $deal->tasks->where('status', '!=', 'cancelled')->values();
        $taskCount = $activeTasks->isNotEmpty() ? $activeTasks->count() : 1;
        $tasksSummary = $activeTasks->isNotEmpty()
            ? $activeTasks->map(function ($task, $idx) {
                $num = $idx + 1;
                $due = $task->due_date ? ' — Target: ' . $task->due_date->format('d M Y') : '';
                $concept = filled($task->creative_concept) ? " ({$task->creative_concept})" : '';

                return "  {$num}. {$task->title} [" . strtoupper($task->platform) . " · {$task->contentTypeLabel()}]{$concept}{$due}";
            })->implode("\n")
            : '  1. 1x Video Review (Reel/TikTok) + Link Bio';

        $replacements = [
            '{kol_name}' => $kol->real_name ?: $kol->name,
            '{campaign_name}' => $campaign->name,
            '{product_names}' => $productNames,
            '{agreed_rate}' => $agreedRate,
            '{task_count}' => (string) $taskCount,
            '{tasks_summary}' => $tasksSummary,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $this->templateBody);
    }

    public function sendSingleInternal(string $dealId): void
    {
        $deal = CampaignKol::with(['kol', 'campaign.products', 'kol.products', 'tasks'])->findOrFail($dealId);
        $message = $this->renderTemplate($deal);
        $sender = Auth::user();

        if (! $sender || ! $deal->kol) {
            $this->error('Pengirim atau data KOL tidak valid.');
            return;
        }

        DB::transaction(function () use ($deal, $sender, $message) {
            app(KolChatService::class)->sendMessage(
                $deal->kol,
                $sender,
                $message,
                $deal,
                'sow_broadcast'
            );

            $deal->update([
                'sow_content' => $message,
                'sow_sent_at' => now(),
            ]);
        });

        $this->success("SoW berhasil dikirim ke Internal Chat {$deal->kol->name}!");
    }

    public function sendBulkInternal(): void
    {
        if (empty($this->selectedKols)) {
            $this->warning('Pilih minimal satu KOL untuk dikirimi SoW.');
            return;
        }

        $sender = Auth::user();
        if (! $sender) {
            $this->error('Sesi pengguna tidak ditemukan.');
            return;
        }

        $deals = CampaignKol::with(['kol', 'campaign.products', 'kol.products', 'tasks'])
            ->whereIn('id', $this->selectedKols)
            ->get();

        $chat = app(KolChatService::class);
        $sentCount = 0;

        DB::transaction(function () use ($deals, $sender, $chat, &$sentCount) {
            foreach ($deals as $deal) {
                if (! $deal->kol) {
                    continue;
                }

                $message = $this->renderTemplate($deal);
                $chat->sendMessage($deal->kol, $sender, $message, $deal, 'sow_broadcast');

                $deal->update([
                    'sow_content' => $message,
                    'sow_sent_at' => now(),
                ]);
                $sentCount++;
            }
        });

        $this->success("SoW berhasil dikirim ke {$sentCount} KOL via Internal Chat!");
    }

    public function markAsSent(string $dealId): void
    {
        $deal = CampaignKol::with(['kol', 'campaign.products', 'kol.products'])->findOrFail($dealId);
        $message = $this->renderTemplate($deal);

        $deal->update([
            'sow_content' => $message,
            'sow_sent_at' => now(),
        ]);

        $this->success("Status SoW untuk {$deal->kol->name} ditandai sudah terkirim.");
    }

    public function render()
    {
        $campaigns = Campaign::orderByDesc('created_at')->get();
        $currentCampaign = $campaigns->firstWhere('id', $this->campaignId);

        $allCampaignDeals = filled($this->campaignId)
            ? CampaignKol::query()
                ->with(['kol.products', 'kol.socials', 'campaign.products', 'tasks'])
                ->where('campaign_id', $this->campaignId)
                ->get()
            : collect();

        $deals = $this->statusFilter === 'all'
            ? $allCampaignDeals
            : $allCampaignDeals->where('deal_status', $this->statusFilter)->values();

        $statusCounts = [
            'all' => $allCampaignDeals->count(),
            'deal_agreed' => $allCampaignDeals->where('deal_status', 'deal_agreed')->count(),
            'negotiating' => $allCampaignDeals->where('deal_status', 'negotiating')->count(),
            'contacted' => $allCampaignDeals->where('deal_status', 'contacted')->count(),
        ];

        $broadcastStats = [
            'total' => $allCampaignDeals->count(),
            'sent' => $allCampaignDeals->whereNotNull('sow_sent_at')->count(),
            'pending' => $allCampaignDeals->whereNull('sow_sent_at')->count(),
        ];

        $previewDeal = null;
        if ($this->previewDealId) {
            $previewDeal = $deals->firstWhere('id', $this->previewDealId);
        }
        if (!$previewDeal && $deals->isNotEmpty()) {
            $previewDeal = $deals->first();
        }

        return view('livewire.campaigns.broadcast', [
            'campaigns' => $campaigns,
            'currentCampaign' => $currentCampaign,
            'deals' => $deals,
            'statusCounts' => $statusCounts,
            'broadcastStats' => $broadcastStats,
            'previewDeal' => $previewDeal,
        ])->layout('layouts.app');
    }
}
