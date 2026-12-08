<?php

namespace App\Services;

use App\Models\CampaignKol;
use App\Models\CampaignTask;
use App\Models\VideoSubmission;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CampaignTaskService
{
    /**
     * Synchronize task rows for a CampaignKol deal while preserving linked submissions/contents.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{success: bool, message: string, warnings: array<int, string>, total_budget: float}
     */
    public function syncTasksForDeal(CampaignKol $deal, array $rows, bool $syncAgreedRate = true): array
    {
        $deal->loadMissing(['campaign', 'tasks']);

        if ($deal->campaign?->isLocked()) {
            return [
                'success' => false,
                'message' => 'Campaign sudah berstatus Selesai dan terkunci.',
                'warnings' => [],
                'total_budget' => (float) ($deal->agreed_rate ?? 0),
            ];
        }

        if (empty($rows)) {
            return [
                'success' => false,
                'message' => 'Tambahkan minimal 1 task konten untuk disimpan.',
                'warnings' => [],
                'total_budget' => (float) ($deal->agreed_rate ?? 0),
            ];
        }

        $existingTasks = $deal->tasks->keyBy('id');
        $keptIds = [];
        $normalized = [];
        $totalBudget = 0.0;
        $warnings = [];

        $campStart = $deal->campaign?->start_date?->toDateString();
        $campEnd = $deal->campaign?->end_date?->toDateString();

        foreach ($rows as $index => $row) {
            $num = $index + 1;
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                $title = 'VT #' . $num;
            }

            $platform = in_array($row['platform'] ?? '', ['tiktok', 'instagram', 'youtube'], true)
                ? $row['platform']
                : 'tiktok';

            $contentType = trim((string) ($row['content_type'] ?? 'video_review')) ?: 'video_review';
            $cleanBudget = preg_replace('/[^\d]/', '', (string) ($row['budget'] ?? '0'));
            $budget = $cleanBudget !== '' ? (float) $cleanBudget : 0.0;

            $dueDate = ! empty($row['due_date']) ? Carbon::parse($row['due_date'])->toDateString() : null;
            if ($dueDate && $campStart && $campEnd && ($dueDate < $campStart || $dueDate > $campEnd)) {
                $warnings[] = "Target tanggal {$title} ({$dueDate}) berada di luar periode campaign ({$campStart} s/d {$campEnd}).";
            }

            $status = (string) ($row['status'] ?? 'pending_draft');
            if (! array_key_exists($status, CampaignTask::STATUS_META)) {
                $status = 'pending_draft';
            }

            $taskId = ! empty($row['id']) ? (string) $row['id'] : null;
            if ($taskId && $existingTasks->has($taskId)) {
                $keptIds[] = $taskId;
                $existingStatus = $existingTasks->get($taskId)->status;
                // Preserve workflow statuses; only allow administrative transitions (completed / cancelled / pending_draft)
                if (! in_array($status, ['completed', 'cancelled', 'pending_draft'], true)) {
                    $status = $existingStatus;
                } elseif ($status === 'pending_draft' && $existingStatus !== 'cancelled') {
                    $status = $existingStatus;
                }
            } else {
                $taskId = null;
                $status = 'pending_draft';
            }

            if ($status !== 'cancelled') {
                $totalBudget += $budget;
            }

            $normalized[] = [
                'id' => $taskId,
                'task_number' => $num,
                'title' => mb_substr($title, 0, 200),
                'platform' => $platform,
                'content_type' => mb_substr($contentType, 0, 50),
                'creative_concept' => filled($row['creative_concept'] ?? null) ? mb_substr(trim((string) $row['creative_concept']), 0, 255) : null,
                'brief_notes' => filled($row['brief_notes'] ?? null) ? trim((string) $row['brief_notes']) : null,
                'budget' => $budget,
                'due_date' => $dueDate,
                'status' => $status,
            ];
        }

        // Orphan guard: prevent deleting tasks that already have submissions or live contents
        foreach ($existingTasks as $existingId => $existingTask) {
            if (! in_array($existingId, $keptIds, true)) {
                $hasLinks = $existingTask->submissions()->exists() || $existingTask->contents()->exists();
                if ($hasLinks) {
                    return [
                        'success' => false,
                        'message' => "Task \"{$existingTask->title}\" tidak dapat dihapus karena sudah memiliki draft video atau konten live. Ubah statusnya menjadi Dibatalkan jika tidak dilanjutkan.",
                        'warnings' => [],
                        'total_budget' => $totalBudget,
                    ];
                }
            }
        }

        $campaign = $deal->campaign;
        if ($campaign && (float) $campaign->budget > 0 && $totalBudget > 0) {
            $otherAllocated = (float) CampaignKol::where('campaign_id', $campaign->id)
                ->where('id', '!=', $deal->id)
                ->whereNotIn('deal_status', ['rejected'])
                ->sum('agreed_rate');
            $remaining = max(0, (float) $campaign->budget - $otherAllocated);

            if ($totalBudget > $remaining) {
                $warnings[] = 'Total budget task (Rp ' . number_format($totalBudget, 0, ',', '.') . ') melebihi sisa anggaran campaign (Rp ' . number_format($remaining, 0, ',', '.') . ').';
            }
        }

        $currentAgreedRate = (float) ($deal->agreed_rate ?? 0);

        if ($totalBudget > ($currentAgreedRate + 0.01)) {
            return [
                'success' => false,
                'message' => 'Total budget seluruh task aktif (Rp ' . number_format($totalBudget, 0, ',', '.') . ') melebihi Agreed Rate deal (Rp ' . number_format($currentAgreedRate, 0, ',', '.') . '). Jumlah agregat task harus <= Agreed Rate.',
                'warnings' => [],
                'total_budget' => $totalBudget,
            ];
        }

        if ($currentAgreedRate > 0 && $totalBudget > 0 && ($currentAgreedRate - $totalBudget) > 0.01) {
            $warnings[] = 'Total budget task (Rp ' . number_format($totalBudget, 0, ',', '.') . ') lebih rendah dari Agreed Rate deal (Rp ' . number_format($currentAgreedRate, 0, ',', '.') . ').';
        }

        DB::transaction(function () use ($deal, $existingTasks, $keptIds, $normalized) {
            // Delete only safe removed tasks
            $toDelete = $existingTasks->keys()->diff($keptIds)->all();
            if (! empty($toDelete)) {
                CampaignTask::where('campaign_kol_id', $deal->id)
                    ->whereIn('id', $toDelete)
                    ->delete();
            }

            foreach ($normalized as $payload) {
                $id = $payload['id'];
                unset($payload['id']);

                if ($id && $existingTasks->has($id)) {
                    $existingTasks->get($id)->update($payload);
                } else {
                    $deal->tasks()->create($payload);
                }
            }
        });

        return [
            'success' => true,
            'message' => count($normalized) . ' task konten berhasil disimpan untuk ' . ($deal->kol?->name ?? 'KOL') . '.',
            'warnings' => $warnings,
            'total_budget' => $totalBudget,
        ];
    }

    /**
     * Compute next draft version scoped per task when available, falling back to deal-level.
     */
    public function nextVersionFor(string $campaignKolId, ?string $campaignTaskId): int
    {
        if ($campaignTaskId) {
            $max = VideoSubmission::where('campaign_task_id', $campaignTaskId)->max('version');

            return ((int) ($max ?? 0)) + 1;
        }

        $max = VideoSubmission::where('campaign_kol_id', $campaignKolId)->max('version');

        return ((int) ($max ?? 0)) + 1;
    }

    /**
     * Sync parent CampaignTask status (and Deal Pipeline stage) based on the latest submission lifecycle state.
     */
    public function syncTaskStatusFromSubmission(VideoSubmission $submission): void
    {
        if ($submission->campaign_task_id) {
            $task = CampaignTask::find($submission->campaign_task_id);
            if ($task && ! in_array($task->status, ['cancelled', 'completed'], true)) {
                $mappedStatus = match ($submission->status) {
                    'pending_review' => 'in_review',
                    'revision_requested' => 'revision_requested',
                    'approved' => 'approved',
                    'published' => 'published',
                    default => null,
                };

                if ($mappedStatus && $task->status !== $mappedStatus) {
                    $task->update(['status' => $mappedStatus]);
                }
            }
        }

        $deal = CampaignKol::with('tasks')->find($submission->campaign_kol_id);
        if (! $deal || $deal->deal_status === 'rejected') {
            return;
        }

        $activeTasks = $deal->tasks->where('status', '!=', 'cancelled');

        if ($submission->status === 'revision_requested') {
            if (in_array($deal->deal_status, ['deal_agreed', 'product_sent', 'awaiting_draft', 'confirmed'], true)) {
                $deal->update(['deal_status' => 'revision_requested']);
            }
            return;
        }

        if ($submission->status === 'pending_review' && $deal->deal_status === 'revision_requested') {
            $stillNeedsRevision = $activeTasks->contains(fn ($t) => $t->status === 'revision_requested');
            if (! $stillNeedsRevision) {
                $deal->update(['deal_status' => 'awaiting_draft']);
            }
            return;
        }

        if (in_array($submission->status, ['approved', 'published'], true)) {
            $allDone = $activeTasks->isNotEmpty()
                ? $activeTasks->every(fn ($t) => in_array($t->status, ['approved', 'published', 'completed'], true))
                : true;

            if ($allDone && $deal->deal_status !== 'completed') {
                $deal->update(['deal_status' => 'completed']);
            }
        }
    }
}
