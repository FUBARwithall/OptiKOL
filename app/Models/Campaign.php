<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget' => 'decimal:2',
            'target_er' => 'decimal:2',
            'target_views' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sowTemplates(): HasMany
    {
        return $this->hasMany(SowTemplate::class);
    }

    public function campaignKols(): HasMany
    {
        return $this->hasMany(CampaignKol::class);
    }

    public function kols(): BelongsToMany
    {
        return $this->belongsToMany(Kol::class, 'campaign_kol')
            ->using(CampaignKol::class)
            ->withPivot(['id', 'deal_status', 'agreed_rate', 'sow_content', 'sow_sent_at'])
            ->withTimestamps();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'campaign_products')->withTimestamps();
    }

    public function isLocked(): bool
    {
        return $this->status === 'completed';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (blank($search)) {
            return $query;
        }
        $term = '%' . mb_strtolower(trim($search)) . '%';
        return $query->where(function (Builder $q) use ($term) {
            $q->whereRaw('LOWER(name) LIKE ?', [$term])
              ->orWhereRaw('LOWER(COALESCE(objective, \'\')) LIKE ?', [$term]);
        });
    }
}
