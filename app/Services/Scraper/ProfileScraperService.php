<?php

namespace App\Services\Scraper;

use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\KolSocialContent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProfileScraperService
{
    protected string $apifyBase = 'https://api.apify.com/v2';

    public function resolveToken(): ?string
    {
        $token = \App\Models\AppSetting::get('apify_api_token');

        return filled($token) ? trim((string) $token) : null;
    }

    public function hasConfiguredToken(): bool
    {
        return $this->resolveToken() !== null;
    }

    public function formatApifyError(int $status, ?string $rawMessage = null): string
    {
        $msg = trim((string) $rawMessage);
        $lower = strtolower($msg);

        if ($status === 401) {
            return 'Token Apify tidak valid atau sudah kedaluwarsa. Periksa Pengaturan API.';
        }

        if ($status === 402 || $status === 403 || str_contains($lower, 'quota') || str_contains($lower, 'limit') || str_contains($lower, 'credit') || str_contains($lower, 'usage') || str_contains($lower, 'exceeded')) {
            return 'Kuota atau saldo token Apify sudah habis. Silakan isi ulang atau ganti token di Pengaturan API.';
        }

        return $msg !== '' ? "Apify error (HTTP {$status}): {$msg}" : "Apify error (HTTP {$status}).";
    }

    /**
     * Scrape creator profile metrics (followers, average views, sample videos).
     * Uses Apify when configured. No synthetic fallback is generated.
     */

    /**
     * Call the appropriate Apify actor for TikTok or Instagram.
     * Uses synchronous run (waitForFinish=120s) then fetches dataset items.
     */

    // -------------------------------------------------------------------------
    // TikTok — actor: clockworks/tiktok-scraper
    // -------------------------------------------------------------------------

    // -------------------------------------------------------------------------
    // Instagram — actor: apify/instagram-profile-scraper
    // -------------------------------------------------------------------------

    // -------------------------------------------------------------------------
    // YouTube — actor: streamers/youtube-scraper
    // -------------------------------------------------------------------------

    // -------------------------------------------------------------------------
    // Apify shared runner & async controls
    // -------------------------------------------------------------------------

    /**
     * Start an Apify actor run asynchronously (returns immediately with runId).
     */
    public static function sanitizeExternalUrl(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        return $trimmed;
    }

    public function startActorRun(string $platform, string $username): array
    {
        $cleanUsername = ltrim(trim($username), '@');

        if (! preg_match('/^[A-Za-z0-9._-]{1,64}$/', $cleanUsername)) {
            return [
                'success' => false,
                'message' => 'Username sosial tidak valid untuk scraping.',
            ];
        }

        $token = $this->resolveToken();

        if (! $token) {
            return [
                'success' => false,
                'message' => 'Token Apify belum dikonfigurasi di Pengaturan API.',
            ];
        }

        $platform = strtolower($platform);
        $actorId = match ($platform) {
            'tiktok'    => 'clockworks~tiktok-scraper',
            'instagram' => 'apify~instagram-reel-scraper',
            'youtube'   => 'streamers~youtube-scraper',
            default     => null,
        };

        if (! $actorId) {
            return [
                'success' => false,
                'message' => "Platform '{$platform}' is not supported.",
            ];
        }

        $input = match ($platform) {
            'tiktok' => [
                'profiles' => ["https://www.tiktok.com/@{$cleanUsername}"],
                'resultsPerPage' => 10,
                'shouldDownloadVideos' => false,
                'shouldDownloadCovers' => false,
                'shouldDownloadSubtitles' => false,
                'shouldDownloadSlideshowImages' => false,
            ],
            'instagram' => [
                'username'        => [$cleanUsername],
                'resultsLimit'    => 20,
                'skipPinnedPosts' => false,
            ],
            'youtube' => [
                'startUrls' => [[
                    'url' => str_starts_with($cleanUsername, 'UC')
                        ? "https://www.youtube.com/channel/{$cleanUsername}"
                        : "https://www.youtube.com/@{$cleanUsername}",
                ]],
                'maxResults' => 10,
                'downloadVideos' => false,
                'downloadSubtitles' => false,
            ],
        };

        try {
            $runUrl = "{$this->apifyBase}/acts/{$actorId}/runs";
            $response = Http::withToken($token)
                ->timeout(15)
                ->post($runUrl, $input);

            if (! $response->successful()) {
                $errMsg = $response->json('error.message') ?? $response->body();
                return ['success' => false, 'message' => $this->formatApifyError($response->status(), $errMsg)];
            }

            $run = $response->json('data') ?? $response->json();
            $runId = $run['id'] ?? null;

            if (! $runId) {
                return ['success' => false, 'message' => 'No run ID received from Apify.'];
            }

            return [
                'success'  => true,
                'run_id'   => $runId,
                'actor_id' => $actorId,
                'platform' => $platform,
                'username' => $cleanUsername,
            ];
        } catch (\Throwable $e) {
            Log::error("Failed to start Apify actor for {$platform}/{$cleanUsername}: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Poll run status and fetch/parse data once SUCCEEDED.
     */
    public function checkActorRun(string $actorId, string $runId, string $platform, string $username): array
    {
        $token = $this->resolveToken();
        if (! $token) {
            return ['status' => 'FAILED', 'message' => 'Token Apify belum dikonfigurasi di Pengaturan API.'];
        }

        try {
            $response = Http::withToken($token)
                ->timeout(15)
                ->get("{$this->apifyBase}/acts/{$actorId}/runs/{$runId}");

            if (! $response->successful()) {
                $errMsg = $response->json('error.message') ?? $response->body();
                return ['status' => 'FAILED', 'message' => $this->formatApifyError($response->status(), $errMsg)];
            }

            $run = $response->json('data') ?? $response->json();
            $status = $run['status'] ?? 'RUNNING';

            if (! in_array($status, ['SUCCEEDED', 'FAILED', 'ABORTED', 'TIMED-OUT'])) {
                return ['status' => 'RUNNING'];
            }

            if ($status !== 'SUCCEEDED') {
                return ['status' => $status, 'message' => "Run ended with status {$status}"];
            }

            // Fetch dataset items
            $defaultDatasetId = $run['defaultDatasetId'] ?? null;
            $itemsUrl = $defaultDatasetId
                ? "{$this->apifyBase}/datasets/{$defaultDatasetId}/items"
                : "{$this->apifyBase}/acts/{$actorId}/runs/{$runId}/dataset/items";

            $itemsResponse = Http::withToken($token)->timeout(25)->get($itemsUrl, ['limit' => 10]);
            $items = $itemsResponse->successful() ? $itemsResponse->json() : [];

            $parsed = $this->parseItems($platform, $username, is_array($items) ? $items : []);

            // For Instagram: If followers is 0 (since reel scraper only returns videos), fetch live profile followers
            if ($platform === 'instagram' && empty($parsed['followers'])) {
                $followers = $this->fetchInstagramFollowerCount($username, $token);
                if ($followers > 0) {
                    $parsed['followers'] = $followers;
                }
            }

            return [
                'status'  => 'SUCCEEDED',
                'metrics' => $parsed,
            ];
        } catch (\Throwable $e) {
            Log::warning("Apify check error: " . $e->getMessage());
            return ['status' => 'RUNNING'];
        }
    }

    /**
     * Quick fetch of live Instagram follower count via profile actor.
     */
    public function fetchInstagramFollowerCount(string $username, string $token): int
    {
        try {
            $resp = Http::withToken($token)
                ->timeout(30)
                ->post("{$this->apifyBase}/acts/apify~instagram-profile-scraper/run-sync-get-dataset-items", [
                    'usernames' => [$username],
                ]);

            if ($resp->successful()) {
                $items = $resp->json();
                if (is_array($items) && isset($items[0]['followersCount'])) {
                    return (int) $items[0]['followersCount'];
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to fetch IG profile followers for {$username}: " . $e->getMessage());
        }

        return 0;
    }

    /**
     * Abort an ongoing Apify actor run.
     */
    public function abortActorRun(string $actorId, string $runId): bool
    {
        $token = \App\Models\AppSetting::get('apify_api_token');
        if (empty($token) || empty($runId)) {
            return false;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->post("{$this->apifyBase}/acts/{$actorId}/runs/{$runId}/abort");

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning("Failed to abort Apify run {$runId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Parse items according to platform.
     */
    public function parseItems(string $platform, string $username, array $items): array
    {
        return match (strtolower($platform)) {
            'tiktok'    => $this->parseTikTokItems($username, $items),
            'instagram' => $this->parseInstagramItems($username, $items),
            'youtube'   => $this->parseYouTubeItems($username, $items),
            default     => ['success' => false, 'message' => "Unsupported platform {$platform}"],
        };
    }

    protected function parseTikTokItems(string $username, array $items): array
    {
        if (empty($items)) {
            return ['success' => false, 'message' => "TikTok: no data returned for @{$username}."];
        }

        $first = $items[0];
        $followers = (int) ($first['authorMeta']['fans'] ?? $first['authorMeta']['followers'] ?? 0);
        $views = array_map(fn($v) => (int) ($v['playCount'] ?? $v['videoMeta']['playCount'] ?? 0), $items);
        $avgViews = count($views) > 0 ? (int) round(array_sum($views) / count($views)) : 0;
        $medianViews = $this->median($views);

        $sampleVideos = array_values(array_map(function ($v, $index) {
            $likes    = (int) ($v['diggCount']    ?? 0);
            $comments = (int) ($v['commentCount'] ?? 0);
            $shares   = (int) ($v['shareCount']   ?? 0);
            $saves    = (int) ($v['collectCount'] ?? 0);
            return [
                'video_number' => $index + 1,
                'external_id'  => $v['id'] ?? null,
                'content_url'  => $v['webVideoUrl'] ?? null,
                'title'        => $v['text'] ?? null,
                'published_at' => isset($v['createTime']) ? date('Y-m-d H:i:s', (int) $v['createTime']) : null,
                'views'        => (int) ($v['playCount'] ?? 0),
                'likes'        => $likes,
                'comments'     => $comments,
                'shares'       => $shares,
                'saves'        => $saves,
                'content_type' => 'video',
            ];
        }, $items, array_keys($items)));

        $erValues = array_map(function ($v) {
            $vViews = (int) ($v['playCount'] ?? 0);
            return $vViews > 0 ? (( (int)($v['diggCount'] ?? 0) + (int)($v['commentCount'] ?? 0) + (int)($v['shareCount'] ?? 0) ) / $vViews) * 100 : 0;
        }, $items);

        return [
            'success'         => true,
            'platform'        => 'tiktok',
            'username'        => $username,
            'profile_url'     => "https://www.tiktok.com/@{$username}",
            'followers'       => $followers,
            'avg_views'       => $avgViews,
            'median_views'    => $medianViews,
            'engagement_rate' => count($erValues) > 0 ? round(array_sum($erValues) / count($erValues), 4) : 0,
            'sample_videos'   => $sampleVideos,
        ];
    }

    protected function parseInstagramItems(string $username, array $items): array
    {
        if (empty($items)) {
            return ['success' => false, 'message' => "Instagram: no Reels data returned for @{$username}."];
        }

        // 1. Sort by timestamp descending so the truly newest reels are always first
        usort($items, function ($a, $b) {
            $timeA = isset($a['timestamp']) ? strtotime($a['timestamp']) : 0;
            $timeB = isset($b['timestamp']) ? strtotime($b['timestamp']) : 0;
            return $timeB <=> $timeA;
        });

        // 2. Extract profile details
        $first = $items[0];
        $followers = (int) (
            $first['owner']['followersCount'] ??
            $first['ownerFollowersCount'] ??
            $first['authorMeta']['followers'] ??
            $first['followersCount'] ??
            0
        );

        $sampleVideos = [];
        foreach (array_slice($items, 0, 10) as $index => $reel) {
            // Priority: videoPlayCount > playCount > igPlayCount > videoViewCount
            $vViews   = (int) (
                $reel['videoPlayCount'] ??
                $reel['playCount'] ??
                $reel['igPlayCount'] ??
                $reel['videoViewCount'] ??
                0
            );
            $likes    = (int) ($reel['likesCount'] ?? $reel['likeCount'] ?? 0);
            $comments = (int) ($reel['commentsCount'] ?? $reel['commentCount'] ?? 0);
            $shares   = (int) ($reel['sharesCount'] ?? $reel['shareCount'] ?? 0);

            $sampleVideos[] = [
                'video_number' => $index + 1,
                'external_id'  => $reel['id'] ?? $reel['shortCode'] ?? null,
                'content_url'  => $reel['url'] ?? (isset($reel['shortCode']) ? "https://www.instagram.com/reel/{$reel['shortCode']}/" : null),
                'title'        => $reel['caption'] ?? $reel['title'] ?? null,
                'published_at' => $reel['timestamp'] ?? null,
                'views'        => $vViews,
                'likes'        => $likes,
                'comments'     => $comments,
                'shares'       => $shares,
                'content_type' => 'reel',
            ];
        }

        $viewCounts  = array_map(fn($v) => $v['views'], $sampleVideos);
        $avgViews    = count($viewCounts) > 0 ? (int) round(array_sum($viewCounts) / count($viewCounts)) : 0;
        $medianViews = $this->median($viewCounts);

        $erValues = array_map(function ($v) {
            return $v['views'] > 0 ? (($v['likes'] + $v['comments'] + $v['shares']) / $v['views']) * 100 : 0;
        }, $sampleVideos);

        $engagementRate = count($erValues) > 0 ? round(array_sum($erValues) / count($erValues), 4) : 0;

        return [
            'success'         => true,
            'platform'        => 'instagram',
            'username'        => $username,
            'profile_url'     => "https://www.instagram.com/{$username}/",
            'followers'       => $followers,
            'avg_views'       => $avgViews,
            'median_views'    => $medianViews,
            'engagement_rate' => $engagementRate,
            'sample_videos'   => $sampleVideos,
        ];
    }

    protected function parseYouTubeItems(string $username, array $items): array
    {
        if (empty($items)) {
            return ['success' => false, 'message' => "YouTube: no data returned for @{$username}."];
        }

        $first = $items[0];
        $followers = (int) ($first['channelSubscriberCount'] ?? $first['numberOfSubscribers'] ?? $first['channelInfo']['subscriberCount'] ?? 0);
        $channelUrl = str_starts_with($username, 'UC')
            ? "https://www.youtube.com/channel/{$username}"
            : "https://www.youtube.com/@{$username}";

        $sampleVideos = [];
        foreach (array_slice($items, 0, 10) as $index => $v) {
            $views    = (int) ($v['viewCount'] ?? $v['views'] ?? 0);
            $likes    = (int) ($v['likeCount'] ?? $v['likes'] ?? 0);
            $comments = (int) ($v['commentsCount'] ?? $v['commentCount'] ?? $v['comments'] ?? 0);

            $sampleVideos[] = [
                'video_number' => $index + 1,
                'external_id'  => $v['id'] ?? $v['videoId'] ?? null,
                'content_url'  => $v['url'] ?? (isset($v['id']) ? "https://www.youtube.com/watch?v={$v['id']}" : null),
                'title'        => $v['title'] ?? null,
                'published_at' => $v['date'] ?? $v['uploadDate'] ?? null,
                'views'        => $views,
                'likes'        => $likes,
                'comments'     => $comments,
                'shares'       => 0,
                'content_type' => 'video',
            ];
        }

        $viewCounts = array_map(fn($v) => $v['views'], $sampleVideos);
        $avgViews = count($viewCounts) > 0 ? (int) round(array_sum($viewCounts) / count($viewCounts)) : 0;
        $medianViews = $this->median($viewCounts);
        $erValues = array_map(fn($v) => $v['views'] > 0 ? (($v['likes'] + $v['comments']) / $v['views']) * 100 : 0, $sampleVideos);

        return [
            'success'         => true,
            'platform'        => 'youtube',
            'username'        => $username,
            'profile_url'     => $channelUrl,
            'followers'       => $followers,
            'avg_views'       => $avgViews,
            'median_views'    => $medianViews,
            'engagement_rate' => count($erValues) > 0 ? round(array_sum($erValues) / count($erValues), 4) : 0,
            'sample_videos'   => $sampleVideos,
        ];
    }

    /**
     * Apply parsed metrics to a Kol and KolSocial record.
     */
    public function applyMetrics(Kol $kol, KolSocial $social, array $metrics): bool
    {
        if (empty($metrics['success'])) {
            return false;
        }

        $followerCount = $metrics['followers'] > 0
            ? $metrics['followers']
            : ($social->follower_count > 0 ? $social->follower_count : ($kol->follower_count ?: 0));

        $effectiveRate = $social->rate_card !== null && (float) $social->rate_card > 0
            ? (float) $social->rate_card
            : (float) $kol->rate_card;

        $avgCpm = $effectiveRate > 0 && $metrics['avg_views'] > 0
            ? round(($effectiveRate / $metrics['avg_views']) * 1000, 2)
            : null;
        $medianCpm = $effectiveRate > 0 && $metrics['median_views'] > 0
            ? round(($effectiveRate / $metrics['median_views']) * 1000, 2)
            : null;
        $cpmStatus = $avgCpm !== null ? Kol::determineCpmStatus($avgCpm) : null;

        $safeProfileUrl = self::sanitizeExternalUrl($metrics['profile_url'] ?? null) ?? $social->profile_url;

        DB::transaction(function () use ($social, $metrics, $followerCount, $avgCpm, $medianCpm, $cpmStatus, $safeProfileUrl) {
            $social->update([
                'profile_url'           => $safeProfileUrl,
                'follower_count'        => $followerCount,
                'tier'                  => Kol::determineTier($followerCount),
                'avg_views'             => $metrics['avg_views'],
                'median_views'          => $metrics['median_views'],
                'cpm_calculated'        => $avgCpm,
                'median_cpm_calculated' => $medianCpm,
                'cpm_status'            => $cpmStatus,
                'engagement_rate'       => $metrics['engagement_rate'] ?? 0,
                'raw_video_data'        => $metrics['sample_videos'] ?? [],
                'last_scraped_at'       => now(),
            ]);

            $this->syncLatestContent($social, $metrics['sample_videos'] ?? []);
        });

        $this->recalculateAggregates($kol);
        return true;
    }

    /**
     * Run an Apify actor and poll until SUCCEEDED (or timeout).
     * Removes dependency on a single long-held HTTP connection so PHP's
     * max_execution_time is not exceeded.
     *
     * Strategy:
     *  1. POST /runs  (no waitForFinish → returns immediately with run ID)
     *  2. Poll GET /runs/{runId} every 5 s until SUCCEEDED / FAILED / ABORTED
     *  3. Fetch dataset items
     */

    // -------------------------------------------------------------------------
    // DB sync helpers
    // -------------------------------------------------------------------------

    /**
     * Sync and update a KOL and their social record with scraped metrics.
     */

    public function syncLatestContent(KolSocial $social, array $sampleVideos): void
    {
        foreach (array_values($sampleVideos) as $index => $video) {
            $video    = is_array($video) ? $video : ['views' => (int) $video];
            $views    = (int) ($video['views']    ?? 0);
            $likes    = (int) ($video['likes']    ?? 0);
            $comments = (int) ($video['comments'] ?? $video['comments_count'] ?? 0);
            $shares   = (int) ($video['shares']   ?? 0);

            $engagementRate = $views > 0
                ? (($likes + $comments + $shares) / $views) * 100
                : 0;

            KolSocialContent::updateOrCreate(
                [
                    'kol_social_id' => $social->id,
                    'sample_rank'   => (int) ($video['video_number'] ?? $index + 1),
                ],
                [
                    'external_id'    => $video['external_id'] ?? $video['id'] ?? null,
                    'content_url'    => self::sanitizeExternalUrl($video['content_url'] ?? $video['url'] ?? null),
                    'content_type'   => $video['content_type'] ?? 'video',
                    'title'          => $video['title'] ?? null,
                    'published_at'   => $video['published_at'] ?? null,
                    'views'          => $views,
                    'likes'          => $likes,
                    'comments_count' => $comments,
                    'shares'         => $shares,
                    'engagement_rate'=> round($engagementRate, 4),
                    'scraped_at'     => now(),
                    'raw_data'       => $video,
                ],
            );
        }
    }

    public function recalculateAggregates(Kol $kol): void
    {
        $socialStats = $kol->fresh('socials')->socials;

        $aggregateFollowers  = (int)   $socialStats->sum('follower_count');
        $aggregateAvgViews   = (float) $socialStats->sum('avg_views');
        $hasFollowerData     = $socialStats->contains(fn (KolSocial $social) => (int) $social->follower_count > 0);
        $engagementWeight    = (float) $socialStats->sum(
            fn(KolSocial $s) => (float) $s->engagement_rate * (float) $s->avg_views
        );
        $aggregateEngagement = $aggregateAvgViews > 0
            ? round($engagementWeight / $aggregateAvgViews, 4)
            : 0;

        $updates = [
            'follower_count'             => $aggregateFollowers,
            'tier'                       => $hasFollowerData ? Kol::determineTier($aggregateFollowers) : null,
            'aggregate_avg_views'        => $aggregateAvgViews,
            'aggregate_engagement_rate'  => $aggregateEngagement,
            'cpv_calculated'             => 0,
            'cpm_calculated'             => null,
            'cpm_status'                 => null,
        ];

        if ($kol->rate_card > 0 && $aggregateAvgViews > 0) {
            $cpv = round($kol->rate_card / $aggregateAvgViews, 4);
            $cpm = round(($kol->rate_card / $aggregateAvgViews) * 1000, 2);
            $updates['cpv_calculated'] = $cpv;
            $updates['cpm_calculated'] = $cpm;
            $updates['cpm_status']     = Kol::determineCpmStatus($cpm);
        }

        $kol->forceFill($updates)->saveQuietly();
    }

    // -------------------------------------------------------------------------
    // Math helpers
    // -------------------------------------------------------------------------

    protected function median(array $values): int
    {
        if (empty($values)) {
            return 0;
        }
        sort($values);
        $count = count($values);
        $mid   = (int) floor($count / 2);

        return $count % 2 === 0
            ? (int) round(($values[$mid - 1] + $values[$mid]) / 2)
            : (int) $values[$mid];
    }
}
