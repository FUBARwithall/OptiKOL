<?php

namespace App\Livewire\Campaigns;

use App\Models\CampaignKol;
use App\Models\CampaignTask;
use App\Services\CampaignTaskService;
use Livewire\Attributes\On;
use Livewire\Component;
use Mary\Traits\Toast;

class TaskManagerModal extends Component
{
    use Toast;

    public bool $showModal = false;
    public ?string $dealId = null;
    public string $kolName = '';
    public string $campaignName = '';
    public string $dealStatus = 'contacted';
    public float $agreedRate = 0;
    public float $campaignBudget = 0;
    public float $remainingBudget = 0;
    public ?string $campaignStartDate = null;
    public ?string $campaignEndDate = null;
    public bool $isCampaignLocked = false;
    public array $availablePlatforms = ['tiktok', 'instagram', 'youtube'];

    /** @var array<int, array<string, mixed>> */
    public array $taskRows = [];

    #[On('open-task-manager')]
    public function open(string $dealId): void
    {
        $deal = CampaignKol::with([
            'kol.socials',
            'campaign',
            'tasks' => fn ($q) => $q->withCount(['submissions', 'contents'])->orderBy('task_number'),
        ])->find($dealId);

        if (! $deal) {
            $this->error('Data deal KOL tidak ditemukan.');
            return;
        }

        $this->dealId = $deal->id;
        $this->kolName = $deal->kol?->name ?? 'Kreator';
        $this->campaignName = $deal->campaign?->name ?? 'Kampanye';
        $this->dealStatus = $deal->deal_status ?: 'contacted';
        $this->agreedRate = (float) ($deal->agreed_rate ?? 0);
        $this->campaignBudget = (float) ($deal->campaign?->budget ?? 0);
        $this->campaignStartDate = $deal->campaign?->start_date?->toDateString();
        $this->campaignEndDate = $deal->campaign?->end_date?->toDateString();
        $this->isCampaignLocked = (bool) $deal->campaign?->isLocked();

        $otherAllocated = (float) CampaignKol::where('campaign_id', $deal->campaign_id)
            ->where('id', '!=', $deal->id)
            ->whereNotIn('deal_status', ['rejected'])
            ->sum('agreed_rate');
        $this->remainingBudget = max(0, $this->campaignBudget - $otherAllocated);

        $kolPlatforms = $deal->kol?->socials?->pluck('platform')->unique()->values()->all() ?? [];
        $this->availablePlatforms = ! empty($kolPlatforms) ? $kolPlatforms : ['tiktok', 'instagram', 'youtube'];
        $defaultPlatform = $this->availablePlatforms[0] ?? 'tiktok';

        if ($deal->tasks->isNotEmpty()) {
            $this->taskRows = $deal->tasks->map(fn (CampaignTask $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'platform' => $t->platform,
                'content_type' => $t->content_type,
                'creative_concept' => (string) ($t->creative_concept ?? ''),
                'brief_notes' => (string) ($t->brief_notes ?? ''),
                'budget' => $t->budget > 0 ? number_format((float) $t->budget, 0, ',', '.') : '0',
                'due_date' => $t->due_date?->toDateString() ?? '',
                'status' => $t->status,
                'has_links' => ($t->submissions_count > 0 || $t->contents_count > 0),
            ])->values()->all();
        } else {
            $this->taskRows = [[
                'id' => null,
                'title' => 'VT #1 - Konten Utama',
                'platform' => $defaultPlatform,
                'content_type' => $this->defaultContentTypeFor($defaultPlatform),
                'creative_concept' => '',
                'brief_notes' => '',
                'budget' => $this->agreedRate > 0 ? number_format($this->agreedRate, 0, ',', '.') : '0',
                'due_date' => '',
                'status' => 'pending_draft',
                'has_links' => false,
            ]];
        }

        $this->showModal = true;
    }

    public function addTaskRow(): void
    {
        if ($this->isCampaignLocked) {
            return;
        }

        $nextNum = count($this->taskRows) + 1;
        $defaultPlatform = $this->availablePlatforms[0] ?? 'tiktok';

        $this->taskRows[] = [
            'id' => null,
            'title' => 'VT #' . $nextNum,
            'platform' => $defaultPlatform,
            'content_type' => $this->defaultContentTypeFor($defaultPlatform),
            'creative_concept' => '',
            'brief_notes' => '',
            'budget' => '0',
            'due_date' => '',
            'status' => 'pending_draft',
            'has_links' => false,
        ];
    }

    public function removeTaskRow(int $index): void
    {
        if ($this->isCampaignLocked || ! isset($this->taskRows[$index])) {
            return;
        }

        if (! empty($this->taskRows[$index]['has_links'])) {
            $this->warning('Task yang sudah memiliki draft atau konten live tidak dapat dihapus. Ubah statusnya menjadi Dibatalkan.');
            return;
        }

        if (count($this->taskRows) <= 1) {
            $this->warning('Minimal harus ada 1 task konten.');
            return;
        }

        array_splice($this->taskRows, $index, 1);
    }

    public function setRowAdminStatus(int $index, string $status): void
    {
        if ($this->isCampaignLocked || ! isset($this->taskRows[$index])) {
            return;
        }

        if (in_array($status, ['pending_draft', 'completed', 'cancelled'], true)) {
            $this->taskRows[$index]['status'] = $status;
        }
    }

    public function splitBudgetEvenly(): void
    {
        $activeIndexes = [];
        foreach ($this->taskRows as $i => $row) {
            if (($row['status'] ?? 'pending_draft') !== 'cancelled') {
                $activeIndexes[] = $i;
            }
        }

        $count = count($activeIndexes);
        if ($count === 0 || $this->agreedRate <= 0) {
            return;
        }

        $base = floor($this->agreedRate / $count);
        $remainder = $this->agreedRate - ($base * $count);

        foreach ($activeIndexes as $pos => $rowIndex) {
            $amount = $base + ($pos === 0 ? $remainder : 0);
            $this->taskRows[$rowIndex]['budget'] = number_format($amount, 0, ',', '.');
        }
    }

    public function saveTasks(): void
    {
        if (! $this->dealId) {
            return;
        }

        $deal = CampaignKol::with(['kol', 'campaign'])->findOrFail($this->dealId);
        $result = app(CampaignTaskService::class)->syncTasksForDeal($deal, $this->taskRows, false);

        if (! $result['success']) {
            $this->error($result['message']);
            return;
        }

        $this->showModal = false;
        $this->success($result['message']);

        foreach ($result['warnings'] as $warning) {
            $this->warning($warning);
        }

        $this->dispatch('tasks-updated');
    }

    public function updatedTaskRows(mixed $value, ?string $key = null): void
    {
        if ($key !== null && str_ends_with($key, '.platform')) {
            $index = (int) explode('.', $key)[0];
            if (isset($this->taskRows[$index])) {
                $allowed = CampaignTask::contentTypesForPlatform((string) $value);
                $current = (string) ($this->taskRows[$index]['content_type'] ?? '');
                if (! array_key_exists($current, $allowed)) {
                    $this->taskRows[$index]['content_type'] = $this->defaultContentTypeFor((string) $value);
                }
            }
        }
    }

    protected function defaultContentTypeFor(string $platform): string
    {
        return match ($platform) {
            'instagram' => 'reels',
            'youtube' => 'youtube_shorts',
            default => 'tiktok_video',
        };
    }

    public function render()
    {
        $totalTaskBudget = collect($this->taskRows)
            ->filter(fn ($row) => ($row['status'] ?? 'pending_draft') !== 'cancelled')
            ->sum(function ($row) {
                $clean = preg_replace('/[^\d]/', '', (string) ($row['budget'] ?? '0'));

                return $clean !== '' ? (float) $clean : 0.0;
            });

        return view('livewire.campaigns.task-manager-modal', [
            'totalTaskBudget' => $totalTaskBudget,
            'contentTypes' => CampaignTask::CONTENT_TYPES,
            'statusMeta' => CampaignTask::STATUS_META,
        ]);
    }
}
