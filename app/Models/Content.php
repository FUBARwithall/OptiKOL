<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Content extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'scrape_due_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Content $content) {
            // Automatically calculate scrape_due_at = published_at + 7 days
            if ($content->published_at && !$content->scrape_due_at) {
                $content->scrape_due_at = Carbon::parse($content->published_at)->addDays(7);
            }
        });
    }

    public function campaignKol(): BelongsTo
    {
        return $this->belongsTo(CampaignKol::class, 'campaign_kol_id');
    }

    public function campaignTask(): BelongsTo
    {
        return $this->belongsTo(CampaignTask::class, 'campaign_task_id');
    }

    public function videoSubmission(): BelongsTo
    {
        return $this->belongsTo(VideoSubmission::class, 'video_submission_id');
    }

    public function latestMetric(): HasOne
    {
        return $this->hasOne(ContentMetric::class)->latest('created_at');
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(ContentMetric::class);
    }

    public function latestLlmEvaluation(): HasOne
    {
        return $this->hasOne(LlmEvaluation::class)->latest('created_at');
    }

    public function llmEvaluations(): HasMany
    {
        return $this->hasMany(LlmEvaluation::class);
    }

    public function getMetricAttribute(): ?ContentMetric
    {
        return $this->relationLoaded('metrics')
            ? $this->metrics->sortByDesc('created_at')->first()
            : $this->metrics()->latest('created_at')->first();
    }

    public function getLlmEvaluationAttribute(): ?LlmEvaluation
    {
        return $this->relationLoaded('llmEvaluations')
            ? $this->llmEvaluations->sortByDesc('created_at')->first()
            : $this->llmEvaluations()->latest('created_at')->first();
    }
}
