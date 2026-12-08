<?php

namespace App\Models;

use App\Services\Scraper\ProfileScraperService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KolSocial extends Model
{
    use HasFactory, HasUuids;

    public const STALE_AFTER_DAYS = 14;

    protected $guarded = ['id'];

    public function isStale(): bool
    {
        return $this->last_scraped_at !== null
            && $this->last_scraped_at->lt(now()->subDays(self::STALE_AFTER_DAYS));
    }

    protected function casts(): array
    {
        return [
            'follower_count' => 'integer',
            'rate_card' => 'decimal:2',
            'avg_views' => 'decimal:2',
            'median_views' => 'decimal:2',
            'cpm_calculated' => 'decimal:2',
            'median_cpm_calculated' => 'decimal:2',
            'engagement_rate' => 'decimal:4',
            'raw_video_data' => 'array',
            'last_scraped_at' => 'datetime',
        ];
    }

    /**
     * Effective rate card for this platform (falls back to parent KOL rate card).
     */
    public function getEffectiveRateCardAttribute(): float
    {
        if ($this->rate_card !== null && (float) $this->rate_card > 0) {
            return (float) $this->rate_card;
        }

        return (float) ($this->kol?->rate_card ?? 0);
    }

    public function getAvgCpvAttribute(): ?float
    {
        $rate = $this->effective_rate_card;
        $views = (float) $this->avg_views;

        return ($rate > 0 && $views > 0) ? round($rate / $views, 4) : null;
    }

    public function getSafeProfileUrlAttribute(): ?string
    {
        return ProfileScraperService::sanitizeExternalUrl($this->profile_url);
    }

    public function getMedianCpvAttribute(): ?float
    {
        $rate = $this->effective_rate_card;
        $views = (float) $this->median_views;

        return ($rate > 0 && $views > 0) ? round($rate / $views, 4) : null;
    }

    public function kol(): BelongsTo
    {
        return $this->belongsTo(Kol::class);
    }

    public function contents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(KolSocialContent::class, 'kol_social_id')->orderBy('sample_rank');
    }

    public function scrapeRuns(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScrapeRun::class, 'kol_social_id')->latest();
    }
}
