<?php

namespace App\Models;

use App\Services\Scraper\ProfileScraperService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KolSocialContent extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'views' => 'integer',
            'likes' => 'integer',
            'comments_count' => 'integer',
            'shares' => 'integer',
            'engagement_rate' => 'decimal:4',
            'scraped_at' => 'datetime',
            'raw_data' => 'array',
        ];
    }

    public function social(): BelongsTo
    {
        return $this->belongsTo(KolSocial::class, 'kol_social_id');
    }

    public function getSafeContentUrlAttribute(): ?string
    {
        return ProfileScraperService::sanitizeExternalUrl($this->content_url);
    }

    public function getSavesAttribute(): int
    {
        return (int) ($this->raw_data['saves'] ?? $this->raw_data['collectCount'] ?? 0);
    }
}
