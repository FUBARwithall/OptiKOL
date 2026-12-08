<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'avatar_path', 'password', 'role', 'approval_status', 'approved_by', 'approved_at', 'rejection_reason'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasUuids;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isApproved(): bool
    {
        return ($this->approval_status ?? 'approved') === 'approved';
    }

    public function avatarUrl(): ?string
    {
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

    public function kol(): HasOne
    {
        return $this->hasOne(Kol::class, 'user_id');
    }

    /**
     * Resolve the linked Kol profile by user_id or fallback email match.
     */
    public function resolveKolProfile(): ?Kol
    {
        return Kol::where('user_id', $this->id)
            ->orWhere('email', $this->email)
            ->first();
    }

    protected static function booted(): void
    {
        static::saved(function ($user) {
            \Illuminate\Support\Facades\Cache::forget("auth_user_attrs_{$user->id}");
            \Illuminate\Support\Facades\Cache::forget("auth_user_{$user->id}");
        });

        static::deleted(function ($user) {
            \Illuminate\Support\Facades\Cache::forget("auth_user_attrs_{$user->id}");
            \Illuminate\Support\Facades\Cache::forget("auth_user_{$user->id}");
        });
    }
}
