<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Kol extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'follower_count' => 'integer',
            'aggregate_avg_views' => 'decimal:2',
            'aggregate_engagement_rate' => 'decimal:4',
            'cpv_calculated' => 'decimal:4',
            'rate_card' => 'decimal:2',
            'cpm_calculated' => 'decimal:2',
            'product_shipping_checklist' => 'boolean',
            'is_active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Kol $kol) {
            // Auto classify tier based on follower count
            $kol->tier = (int) $kol->follower_count > 0
                ? static::determineTier((int) $kol->follower_count)
                : null;

            // Auto calculate CPM if rate card and average views exist.
            // Clear stale CPM values when the inputs disappear.
            $avgViews = (float) $kol->socials()->sum('avg_views');

            if ($kol->rate_card > 0 && $avgViews > 0) {
                $kol->cpv_calculated = round($kol->rate_card / $avgViews, 4);
                $kol->cpm_calculated = round(($kol->rate_card / $avgViews) * 1000, 2);
                $kol->cpm_status = static::determineCpmStatus($kol->cpm_calculated);
            } else {
                $kol->cpv_calculated = 0;
                $kol->cpm_calculated = null;
                $kol->cpm_status = null;
            }
        });
    }

    /**
     * Brand Tiering Formula based on followers
     */
    public static function determineTier(int $followers): string
    {
        if ($followers < 10000) {
            return 'nano';
        } elseif ($followers <= 50000) {
            return 'micro_b';
        } elseif ($followers <= 100000) {
            return 'micro_a';
        } elseif ($followers <= 250000) {
            return 'middle_b';
        } elseif ($followers <= 500000) {
            return 'middle_a';
        } elseif ($followers <= 750000) {
            return 'macro_b';
        } elseif ($followers <= 1000000) {
            return 'macro_a';
        } elseif ($followers <= 2000000) {
            return 'mega';
        }

        return 'super_mega';
    }

    /**
     * Brand CPM Threshold Formula:
     * < 10.000       => Worth It!
     * 10.000 - 16.000 => Bagus
     * 16.000 - 30.000 => OK
     * 30.000 - 45.000 => Perlu Diperbaiki
     * >= 45.000      => Gagal
     */
    public static function determineCpmStatus(float $cpm): string
    {
        if ($cpm < 10000) {
            return 'worth_it';
        } elseif ($cpm < 16000) {
            return 'bagus';
        } elseif ($cpm < 30000) {
            return 'ok';
        } elseif ($cpm < 45000) {
            return 'perlu_diperbaiki';
        }

        return 'gagal';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function avatarUrl(): ?string
    {
        if ($this->user && ($userAvatar = $this->user->avatarUrl())) {
            return $userAvatar;
        }

        if (blank($this->avatar_path)) {
            return null;
        }

        if (str_starts_with($this->avatar_path, 'http://') || str_starts_with($this->avatar_path, 'https://')) {
            return $this->avatar_path;
        }

        return Storage::disk('public')->exists($this->avatar_path)
            ? Storage::disk('public')->url($this->avatar_path)
            : null;
    }

    public function socials(): HasMany
    {
        return $this->hasMany(KolSocial::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(KolNote::class);
    }

    public function campaignKols(): HasMany
    {
        return $this->hasMany(CampaignKol::class);
    }

    public function campaigns(): BelongsToMany
    {
        return $this->belongsToMany(Campaign::class, 'campaign_kol')
            ->using(CampaignKol::class)
            ->withPivot(['id', 'deal_status', 'agreed_rate', 'sow_content', 'sow_sent_at'])
            ->withTimestamps();
    }

    public function personas(): BelongsToMany
    {
        return $this->belongsToMany(Persona::class, 'kol_persona')->withTimestamps();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'kol_product')->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(KolMessage::class)->orderBy('created_at');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(KolMessage::class)->latest('created_at');
    }
}
