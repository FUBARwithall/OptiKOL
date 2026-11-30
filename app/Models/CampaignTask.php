<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CampaignTask extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    public const CONTENT_TYPES = [
        'video_review' => 'Video Review',
        'reels' => 'IG Reels',
        'tiktok_video' => 'TikTok Video',
        'youtube_shorts' => 'YouTube Shorts',
        'youtube_dedicated' => 'YouTube Dedicated',
        'story' => 'IG/TikTok Story',
        'carousel' => 'Carousel / Photo',
        'live' => 'Live Streaming',
    ];

    public static function contentTypesForPlatform(string $platform): array
    {
        return match ($platform) {
            'tiktok' => [
                'tiktok_video' => 'TikTok Video',
                'video_review' => 'Video Review',
                'story' => 'TikTok Story',
                'live' => 'Live Streaming',
            ],
            'instagram' => [
                'reels' => 'IG Reels',
                'video_review' => 'Video Review',
                'story' => 'IG Story',
                'carousel' => 'Carousel / Photo',
                'live' => 'Live Streaming',
            ],
            'youtube' => [
                'youtube_shorts' => 'YouTube Shorts',
                'youtube_dedicated' => 'YouTube Dedicated',
                'video_review' => 'Video Review',
                'live' => 'Live Streaming',
            ],
            default => self::CONTENT_TYPES,
        };
    }

    public const STATUS_META = [
        'pending_draft' => ['label' => 'Menunggu Draft', 'badge' => 'bg-slate-100 text-slate-700 border-slate-300'],
        'in_review' => ['label' => 'Review Draft', 'badge' => 'bg-amber-50 text-amber-700 border-amber-300'],
        'revision_requested' => ['label' => 'Perlu Revisi', 'badge' => 'bg-rose-50 text-rose-700 border-rose-300'],
        'approved' => ['label' => 'Siap Tayang', 'badge' => 'bg-blue-50 text-blue-700 border-blue-300'],
        'published' => ['label' => 'Sudah Tayang', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-300'],
        'completed' => ['label' => 'Selesai', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-400'],
        'cancelled' => ['label' => 'Dibatalkan', 'badge' => 'bg-slate-100 text-slate-400 border-slate-200'],
    ];

    protected function casts(): array
    {
        return [
            'task_number' => 'integer',
            'budget' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function campaignKol(): BelongsTo
    {
        return $this->belongsTo(CampaignKol::class, 'campaign_kol_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(VideoSubmission::class, 'campaign_task_id')->orderByDesc('version');
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(VideoSubmission::class, 'campaign_task_id')->latestOfMany('version');
    }

    public function contents(): HasMany
    {
        return $this->hasMany(Content::class, 'campaign_task_id')->latest('published_at');
    }

    public function latestContent(): HasOne
    {
        return $this->hasOne(Content::class, 'campaign_task_id')->latestOfMany('published_at');
    }

    public function contentTypeLabel(): string
    {
        return self::CONTENT_TYPES[$this->content_type] ?? ucfirst(str_replace('_', ' ', (string) $this->content_type));
    }

    public function statusLabel(): string
    {
        return self::STATUS_META[$this->status]['label'] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function statusBadgeClass(): string
    {
        return self::STATUS_META[$this->status]['badge'] ?? 'bg-slate-100 text-slate-700 border-slate-300';
    }

    /**
     * Combine task-specific brief notes with deal/campaign SoW for AI auditing & KOL guidance.
     */
    public function effectiveBrief(): string
    {
        $parts = [];
        if (filled($this->creative_concept)) {
            $parts[] = 'Konsep Konten: ' . trim($this->creative_concept);
        }
        if (filled($this->brief_notes)) {
            $parts[] = 'Brief Task (' . $this->title . '): ' . trim($this->brief_notes);
        }

        $deal = $this->campaignKol;
        $baseSow = $deal?->sow_content ?: ($deal?->campaign?->sow ?: null);
        if (filled($baseSow)) {
            $parts[] = 'SoW Utama Kampanye: ' . trim($baseSow);
        }

        return implode("\n\n", $parts) ?: 'Tidak ada SoW tertulis.';
    }
}
