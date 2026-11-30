<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Services\WahaService;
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

    protected WahaService $waha;

    public function boot(WahaService $waha): void
    {
        $this->waha = $waha;
    }

    public function mount(): void
    {
        if (empty($this->campaignId)) {
            $latest = Campaign::where('status', 'active')->latest()->first() 
                ?? Campaign::latest()->first();
            if ($latest) {
                $this->campaignId = $latest->id;
            }
        }

        $this->templateBody = "Halo Kak {kol_name}! 👋\n\nKami dari tim Influencer Relations Torch ingin mengirimkan Scope of Work (SoW) resmi untuk kampanye: *{campaign_name}*.\n\n📦 *Detail Kerjasama & Deliverables ({task_count} Task):*\n• Produk Torch: {product_names}\n• Kesepakatan Fee: {agreed_rate}\n• Rincian Task:\n{tasks_summary}\n• Poin Brief: Tampilkan fitur produk unggulan Torch, daya tahan, dan garansi.\n\nMohon konfirmasi jika draf SoW ini sudah sesuai agar kami dapat segera mengatur pengiriman produk. Terima kasih banyak! 🙏\n\nSalam hangat,\nTorch Influencer Team";
    }

    public function updatedCampaignId(): void
    {
        $this->selectedKols = [];
        $this->selectAll = false;
        $this->previewDealId = null;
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
            : ($kol->products->isNotEmpty() ? $kol->products->pluck('name')->implode(', ') : 'Produk Unggulan Torch');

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

    public function sendSingle(string $dealId): void
    {
        $deal = CampaignKol::with(['kol', 'campaign.products', 'kol.products'])->findOrFail($dealId);
        $phone = $deal->kol->phone;

        if (blank($phone)) {
            $this->error("Nomor telepon untuk {$deal->kol->name} belum diisi di database KOL.");
            return;
        }

        $message = $this->renderTemplate($deal);
        $result = $this->waha->sendText($phone, $message);

        if ($result['success']) {
            $deal->update([
                'sow_content' => $message,
                'sow_sent_at' => now(),
            ]);
            $this->success("SoW berhasil dikirim ke WhatsApp {$deal->kol->name} via WAHA API!");
        } else {
            // Provide feedback with mode
            if ($result['mode'] === 'not_configured') {
                $this->warning("WAHA API belum dikonfigurasi. Silakan gunakan tombol fallback 'Kirim via WA Web'.");
            } else {
                $this->error($result['message']);
            }
        }
    }

    public function sendBulk(): void
    {
        if (empty($this->selectedKols)) {
            $this->warning('Pilih minimal satu KOL untuk dikirimi SoW.');
            return;
        }

        $deals = CampaignKol::with(['kol', 'campaign.products', 'kol.products'])
            ->whereIn('id', $this->selectedKols)
            ->get();

        $successCount = 0;
        $failedCount = 0;

        foreach ($deals as $deal) {
            if (blank($deal->kol->phone)) {
                $failedCount++;
                continue;
            }

            $message = $this->renderTemplate($deal);
            $res = $this->waha->sendText($deal->kol->phone, $message);

            if ($res['success']) {
                $deal->update([
                    'sow_content' => $message,
                    'sow_sent_at' => now(),
                ]);
                $successCount++;
            } else {
                $failedCount++;
            }
        }

        if ($successCount > 0) {
            $this->success("Broadcast selesai: {$successCount} SoW berhasil terkirim!");
        }

        if ($failedCount > 0) {
            $this->warning("{$failedCount} KOL gagal dikirim (nomor kosong atau kendala WAHA API).");
        }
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
        $deals = $this->getDealsQuery()->get();

        $previewDeal = null;
        if ($this->previewDealId) {
            $previewDeal = $deals->firstWhere('id', $this->previewDealId);
        }
        if (!$previewDeal && $deals->isNotEmpty()) {
            $previewDeal = $deals->first();
        }

        $isWahaConfigured = $this->waha->isConfigured();

        return view('livewire.campaigns.broadcast', [
            'campaigns' => $campaigns,
            'currentCampaign' => $currentCampaign,
            'deals' => $deals,
            'previewDeal' => $previewDeal,
            'isWahaConfigured' => $isWahaConfigured,
        ])->layout('layouts.app');
    }
}
