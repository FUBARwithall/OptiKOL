<?php

namespace Database\Seeders;

use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\KolSocialContent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DatabaseSeeder contains demo accounts and sample data; it was skipped in production.');

            return;
        }

        $defaultPassword = env('SEED_DEFAULT_PASSWORD') ?: \Illuminate\Support\Str::random(16);

        // 1. Admin Account
        $admin = User::firstOrCreate(
            ['email' => env('SEED_ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => 'Admin OptiKOL',
                'password' => Hash::make($defaultPassword),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // 2. KOL Specialist Account (e.g. Kak Hadi / Sandi)
        $specialist = User::firstOrCreate(
            ['email' => env('SEED_SPECIALIST_EMAIL', 'specialist@example.com')],
            [
                'name' => 'Hadi (KOL Specialist)',
                'password' => Hash::make($defaultPassword),
                'role' => 'kol_specialist',
                'email_verified_at' => now(),
            ]
        );

        // 3. Sample KOL User & Profile
        $kolUser = User::firstOrCreate(
            ['email' => env('SEED_KOL_EMAIL', 'creator@example.com')],
            [
                'name' => 'Budi Traveler (Sample KOL)',
                'password' => Hash::make($defaultPassword),
                'role' => 'kol',
                'email_verified_at' => now(),
            ]
        );

        $kol = Kol::firstOrCreate(
            ['email' => 'kreator@example.com'],
            [
                'user_id' => $kolUser->id,
                'name' => 'Budi Traveler',
                'phone' => '081234567890',
                'address' => 'Jl. Braga No. 15, Bandung, Jawa Barat',
                'follower_count' => 35000, // Mikro B
                'rate_card' => 500000,
                'cpm_calculated' => 12500, // Worth It / Bagus
                'cpm_status' => 'bagus',
                'tier' => 'micro_b',
            ]
        );

        KolSocial::updateOrCreate(
            ['kol_id' => $kol->id, 'platform' => 'tiktok'],
            [
                'username' => '@buditravels',
                'profile_url' => 'https://www.tiktok.com/@buditravels',
                'follower_count' => 35000,
                'tier' => 'micro_b',
                'avg_views' => 40000,
                'median_views' => 38000,
                'cpm_calculated' => 12500,
                'median_cpm_calculated' => 13157.89,
                'engagement_rate' => 5.2,
                'last_scraped_at' => now(),
                'raw_video_data' => [35000, 42000, 39000, 50000, 41000, 38000, 37000, 45000, 36000, 40000],
            ]
        );

        foreach ([
            [
                'platform' => 'instagram',
                'profile_url' => 'https://www.instagram.com/buditravels',
                'follower_count' => 28000,
                'tier' => 'micro_b',
                'avg_views' => 14500,
                'median_views' => 13200,
                'cpm_calculated' => 34482.76,
                'median_cpm_calculated' => 37878.79,
                'engagement_rate' => 4.1,
            ],
            [
                'platform' => 'youtube',
                'profile_url' => 'https://www.youtube.com/@buditravels',
                'follower_count' => 12000,
                'tier' => 'micro_b',
                'avg_views' => 8200,
                'median_views' => 7600,
                'cpm_calculated' => 60975.61,
                'median_cpm_calculated' => 65789.47,
                'engagement_rate' => 3.6,
            ],
        ] as $account) {
            KolSocial::updateOrCreate(
                ['kol_id' => $kol->id, 'platform' => $account['platform']],
                [
                    'username' => 'buditravels',
                    ...$account,
                    'last_scraped_at' => now(),
                ]
            );
        }

        foreach ($kol->socials()->get() as $social) {
            $videos = is_array($social->raw_video_data) ? $social->raw_video_data : [];

            foreach (array_values($videos) as $index => $video) {
                $video = is_array($video) ? $video : ['views' => (int) $video];
                $views = (int) ($video['views'] ?? 0);
                $likes = (int) ($video['likes'] ?? round($views * 0.04));
                $comments = (int) ($video['comments'] ?? $video['comments_count'] ?? round($views * 0.005));
                $shares = (int) ($video['shares'] ?? round($views * 0.007));
                $video['likes'] = $likes;
                $video['comments'] = $comments;
                $video['shares'] = $shares;

                KolSocialContent::updateOrCreate(
                    ['kol_social_id' => $social->id, 'sample_rank' => (int) ($video['video_number'] ?? $index + 1)],
                    [
                        'views' => $views,
                        'likes' => $likes,
                        'comments_count' => $comments,
                        'shares' => $shares,
                        'engagement_rate' => $views > 0 ? (($likes + $comments + $shares) / $views) * 100 : 0,
                        'scraped_at' => now(),
                        'raw_data' => $video,
                    ],
                );
            }
        }

        $aggregateFollowers = (int) $kol->socials()->sum('follower_count');
        $aggregateAvgViews = (float) $kol->socials()->sum('avg_views');
        $socials = $kol->socials()->get();
        $aggregateEngagement = $aggregateAvgViews > 0
            ? round($socials->sum(function ($social) {
                return (float) $social->engagement_rate * (float) $social->avg_views;
            }) / $aggregateAvgViews, 4)
            : 0;
        $kol->update([
            'follower_count' => $aggregateFollowers,
            'tier' => Kol::determineTier($aggregateFollowers),
            'aggregate_avg_views' => $aggregateAvgViews,
            'aggregate_engagement_rate' => $aggregateEngagement,
        ]);

        if ($kol->rate_card > 0 && $aggregateAvgViews > 0) {
            $cpv = round($kol->rate_card / $aggregateAvgViews, 4);
            $cpm = round(($kol->rate_card / $aggregateAvgViews) * 1000, 2);
            $kol->update([
                'cpv_calculated' => $cpv,
                'cpm_calculated' => $cpm,
                'cpm_status' => Kol::determineCpmStatus($cpm),
            ]);
        }
    }
}
