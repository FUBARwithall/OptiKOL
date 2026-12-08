<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

class CampaignKol extends Pivot
{
    use HasUuids;

    protected $table = 'campaign_kol';

    protected $guarded = ['id'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'agreed_rate' => 'decimal:2',
            'sow_sent_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function kol(): BelongsTo
    {
        return $this->belongsTo(Kol::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CampaignTask::class, 'campaign_kol_id')->orderBy('task_number');
    }

    public function activeTasks(): HasMany
    {
        return $this->hasMany(CampaignTask::class, 'campaign_kol_id')
            ->where('status', '!=', 'cancelled')
            ->orderBy('task_number');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(VideoSubmission::class, 'campaign_kol_id');
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class, 'campaign_kol_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(KolMessage::class, 'campaign_kol_id')->orderBy('created_at');
    }

    /**
     * Ensure at least one default task exists when a deal enters production.
     */
    public function ensureDefaultTask(): CampaignTask
    {
        $existing = $this->tasks()->first();
        if ($existing) {
            return $existing;
        }

        $platform = $this->kol?->socials?->first()?->platform ?? 'tiktok';

        return $this->tasks()->create([
            'task_number' => 1,
            'title' => 'VT #1 - Konten Utama',
            'platform' => $platform,
            'content_type' => 'video_review',
            'budget' => (float) ($this->agreed_rate ?? 0),
            'status' => 'pending_draft',
        ]);
    }
}
