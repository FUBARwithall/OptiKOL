<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VideoSubmission extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
        ];
    }

    public function campaignKol(): BelongsTo
    {
        return $this->belongsTo(CampaignKol::class, 'campaign_kol_id');
    }

    public function campaignTask(): BelongsTo
    {
        return $this->belongsTo(CampaignTask::class, 'campaign_task_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(VideoReview::class, 'video_submission_id');
    }

    public function content(): HasOne
    {
        return $this->hasOne(Content::class, 'video_submission_id');
    }
}
