<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('kol_socials')->whereNotNull('raw_video_data')->get(['id', 'raw_video_data']) as $social) {
            $videos = json_decode($social->raw_video_data, true);

            if (! is_array($videos)) {
                continue;
            }

            foreach (array_values($videos) as $index => $video) {
                $video = is_array($video) ? $video : ['views' => (int) $video];
                $rank = (int) ($video['video_number'] ?? $index + 1);
                $views = (int) ($video['views'] ?? 0);
                $likes = (int) ($video['likes'] ?? 0);
                $comments = (int) ($video['comments'] ?? $video['comments_count'] ?? 0);
                $shares = (int) ($video['shares'] ?? 0);
                $engagementRate = $views > 0
                    ? (($likes + $comments + $shares) / $views) * 100
                    : 0;

                DB::table('kol_social_contents')->updateOrInsert(
                    ['kol_social_id' => $social->id, 'sample_rank' => $rank],
                    [
                        'id' => (string) Str::uuid(),
                        'views' => $views,
                        'likes' => $likes,
                        'comments_count' => $comments,
                        'shares' => $shares,
                        'engagement_rate' => round($engagementRate, 4),
                        'scraped_at' => now(),
                        'raw_data' => json_encode($video),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        }
    }

    public function down(): void
    {
        // The normalized rows are removed with the parent table migration.
    }
};
