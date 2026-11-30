<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class AppSetting extends Model
{
    use HasFactory, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    /**
     * Ambil nilai setting berdasarkan key (otomatis didekripsi jika terenkripsi).
     * MURNI DATABASE: Mengembalikan null jika belum diset di database (tanpa fallback .env).
     */
    public static function get(string $key): ?string
    {
        $setting = static::where('key', $key)->first();

        if (! $setting || $setting->value === null || $setting->value === '') {
            return null;
        }

        if (! $setting->is_encrypted) {
            return $setting->value;
        }

        try {
            return Crypt::decryptString($setting->value);
        } catch (Throwable) {
            // Jika ada data lama yang belum terenkripsi
            return $setting->value;
        }
    }

    /**
     * Simpan nilai setting (otomatis dienkripsi).
     */
    public static function set(string $key, ?string $value, bool $encrypt = true, ?string $description = null): static
    {
        $storedValue = null;

        if ($value !== null && $value !== '') {
            $storedValue = $encrypt ? Crypt::encryptString($value) : $value;
        }

        return static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storedValue,
                'is_encrypted' => $encrypt,
                'description' => $description,
            ]
        );
    }

    /**
     * Cek apakah key sudah terisi di database.
     */
    public static function has(string $key): bool
    {
        $val = static::get($key);
        return ! empty($val);
    }
}
