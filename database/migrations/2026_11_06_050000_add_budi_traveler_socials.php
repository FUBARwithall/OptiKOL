<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $kolId = DB::table('kols')
            ->where('name', 'Budi Traveler')
            ->value('id');

        if (! $kolId) {
            return;
        }

        $now = now();

        foreach ([
            [
                'platform' => 'instagram',
                'profile_url' => 'https://www.instagram.com/buditravels',
            ],
            [
                'platform' => 'youtube',
                'profile_url' => 'https://www.youtube.com/@buditravels',
            ],
        ] as $account) {
            DB::table('kol_socials')->updateOrInsert(
                [
                    'kol_id' => $kolId,
                    'platform' => $account['platform'],
                ],
                [
                    'username' => 'buditravels',
                    'profile_url' => $account['profile_url'],
                    'id' => (string) Str::uuid(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }
    }

    public function down(): void
    {
        $kolId = DB::table('kols')
            ->where('name', 'Budi Traveler')
            ->value('id');

        if ($kolId) {
            DB::table('kol_socials')
                ->where('kol_id', $kolId)
                ->whereIn('platform', ['instagram', 'youtube'])
                ->delete();
        }
    }
};
