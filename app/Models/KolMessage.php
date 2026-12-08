<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KolMessage extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function kol(): BelongsTo
    {
        return $this->belongsTo(Kol::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function campaignKol(): BelongsTo
    {
        return $this->belongsTo(CampaignKol::class, 'campaign_kol_id');
    }

    public function isFromTeam(): bool
    {
        return in_array($this->sender?->role, ['admin', 'kol_specialist'], true);
    }
}
