<?php

namespace App\Services\Scraper;

use App\Models\AppSetting;
use App\Models\Content;
use App\Models\ContentMetric;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContentScraperService
{
    protected string $apifyBase = 'https://api.apify.com/v2';

    /**
     * Scrape live post metrics and comment samples for a published Content record via Apify.
     *
     * @return array{success: bool, message: string, metric: ?ContentMetric}
     */
    public function scrapeContent(Content $content): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $profileScraper = app(ProfileScraperService::class);
        $token = $profileScraper->resolveToken();

        if (! $token) {
            $content->update(['scrape_status' => 'failed']);

            return [
                'success' => false,
                'message' => 'Token Apify belum dikonfigurasi di Pengaturan API.',
                'metric' => null,
            ];
        }

        $platform = strtolower((string) $content->platform);
        $actorConfig = $this->resolveActorConfig($platform, $content->content_url);

        if (! $actorConfig) {
            $content->update(['scrape_status' => 'failed']);

            return [
                'success' => false,
                'message' => "Platform '{$content->platform}' belum didukung untuk scraping konten.",
                'metric' => null,
            ];
        }

        try {
            $runResponse = Http::withToken($token)
                ->timeout(65)
                ->post("{$this->apifyBase}/acts/{$actorConfig['actor']}/runs?waitForFinish=60", $actorConfig['input']);

            if (! $runResponse->successful()) {
                $errMsg = $runResponse->json('error.message') ?? $runResponse->body();
                $content->update(['scrape_status' => 'failed']);

                return [
                    'success' => false,
                    'message' => $profileScraper->formatApifyError($runResponse->status(), $errMsg),
                    'metric' => null,
                ];
            }

            $runData = $runResponse->json('data') ?? $runResponse->json();
            $runId = $runData['id'] ?? null;
            $status = strtoupper((string) ($runData['status'] ?? ''));
            $datasetId = $runData['defaultDatasetId'] ?? null;

            if ($status !== 'SUCCEEDED' || empty($datasetId)) {
                $content->update([
                    'scrape_status' => 'failed',
                    'apify_run_id' => $runId,
                ]);

                return [
                    'success' => false,
                    'message' => "Apify run belum selesai atau gagal (status: {$status}).",
                    'metric' => null,
                ];
            }

            $datasetResponse = Http::withToken($token)
                ->timeout(20)
                ->get("{$this->apifyBase}/datasets/{$datasetId}/items", ['limit' => 5]);

            if (! $datasetResponse->successful()) {
                $content->update([
                    'scrape_status' => 'failed',
                    'apify_run_id' => $runId,
                ]);

                return [
                    'success' => false,
                    'message' => 'Gagal mengambil dataset hasil scraping dari Apify.',
                    'metric' => null,
                ];
            }

            $items = $datasetResponse->json();
            $item = is_array($items) && isset($items[0]) && is_array($items[0]) ? $items[0] : null;

            if (! $item) {
                $content->update([
                    'scrape_status' => 'failed',
                    'apify_run_id' => $runId,
                ]);

                return [
                    'success' => false,
                    'message' => 'Data metrik tidak ditemukan. Pastikan tautan konten valid dan bersifat publik.',
                    'metric' => null,
                ];
            }

            $normalized = $this->normalizeItemMetrics($item);

            if ($platform === 'youtube' && $normalized['comments_count'] > 0 && empty($normalized['comments_sample'])) {
                $normalized['comments_sample'] = $this->fetchYoutubeComments($token, $content->content_url);
            }

            $transcript = $this->extractTranscript($item);
            if ($transcript !== null) {
                $item['extracted_transcript'] = $transcript;
            }

            $metric = ContentMetric::updateOrCreate(
                ['content_id' => $content->id],
                [
                    'views' => $normalized['views'],
                    'likes' => $normalized['likes'],
                    'comments_count' => $normalized['comments_count'],
                    'shares' => $normalized['shares'],
                    'engagement_rate' => $normalized['engagement_rate'],
                    'comments_sample' => $normalized['comments_sample'],
                    'raw_apify_data' => $item,
                    'scraped_at' => now(),
                ]
            );

            $content->update([
                'scrape_status' => 'completed',
                'apify_run_id' => $runId,
            ]);

            return [
                'success' => true,
                'message' => "Scraping {$platform} berhasil disinkronkan via Apify.",
                'metric' => $metric,
            ];
        } catch (Throwable $e) {
            Log::error("ContentScraperService error for Content {$content->id}: {$e->getMessage()}");
            $content->update(['scrape_status' => 'failed']);

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghubungi Apify: ' . $e->getMessage(),
                'metric' => null,
            ];
        }
    }

    /**
     * @return ?array{actor: string, input: array<string, mixed>}
     */
    public static function isAllowedPlatformUrl(string $platform, string $url): bool
    {
        $parts = parse_url(trim($url));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        $allowedHosts = match ($platform) {
            'tiktok' => ['tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com'],
            'instagram' => ['instagram.com'],
            'youtube' => ['youtube.com', 'youtu.be'],
            default => [],
        };

        foreach ($allowedHosts as $allowed) {
            if ($host === $allowed || str_ends_with($host, ".{$allowed}")) {
                return true;
            }
        }

        return false;
    }

    protected function resolveActorConfig(string $platform, string $url): ?array
    {
        if (! self::isAllowedPlatformUrl($platform, $url)) {
            return null;
        }

        return match ($platform) {
            'tiktok' => [
                'actor' => 'clockworks~tiktok-scraper',
                'input' => [
                    'postURLs' => [$url],
                    'resultsPerPage' => 1,
                    'commentsPerPost' => 25,
                    'shouldDownloadVideos' => false,
                    'shouldDownloadCovers' => false,
                    'shouldDownloadSubtitles' => true,
                    'shouldDownloadSlideshowImages' => false,
                ],
            ],
            'instagram' => [
                'actor' => 'apify~instagram-scraper',
                'input' => [
                    'directUrls' => [$url],
                    'resultsType' => 'posts',
                    'resultsLimit' => 1,
                ],
            ],
            'youtube' => [
                'actor' => 'streamers~youtube-scraper',
                'input' => [
                    'startUrls' => [['url' => $url]],
                    'maxResults' => 1,
                    'maxResultStreams' => 0,
                    'maxResultsShorts' => 1,
                    'downloadVideos' => false,
                    'downloadSubtitles' => true,
                ],
            ],
            default => null,
        };
    }

    /**
     * Normalize metrics across TikTok, Instagram, and YouTube Apify actor schemas.
     *
     * @param  array<string, mixed>  $item
     * @return array{views: int, likes: int, comments_count: int, shares: int, engagement_rate: float, comments_sample: array<int, string>}
     */
    protected function normalizeItemMetrics(array $item): array
    {
        $views = (int) ($item['playCount']
            ?? $item['videoPlayCount']
            ?? $item['videoViewCount']
            ?? $item['viewCount']
            ?? $item['views']
            ?? 0);

        $likes = (int) ($item['diggCount']
            ?? $item['likesCount']
            ?? $item['likeCount']
            ?? $item['likes']
            ?? 0);

        $commentsCount = (int) ($item['commentCount']
            ?? $item['commentsCount']
            ?? $item['comments']
            ?? 0);

        $shares = (int) ($item['shareCount']
            ?? $item['sharesCount']
            ?? $item['shares']
            ?? 0);

        $er = $views > 0
            ? min(999.9999, round((($likes + $commentsCount + $shares) / $views) * 100, 4))
            : 0.0;

        $commentsSample = [];
        $rawComments = $item['latestComments'] ?? $item['comments'] ?? $item['topComments'] ?? [];
        if (is_array($rawComments)) {
            foreach (array_slice($rawComments, 0, 20) as $c) {
                $text = is_array($c) ? ($c['text'] ?? $c['comment'] ?? null) : (is_string($c) ? $c : null);
                if (is_string($text) && trim($text) !== '') {
                    $commentsSample[] = trim($text);
                }
            }
        }

        return [
            'views' => max(0, $views),
            'likes' => max(0, $likes),
            'comments_count' => max(0, $commentsCount),
            'shares' => max(0, $shares),
            'engagement_rate' => $er,
            'comments_sample' => $commentsSample,
        ];
    }

    /**
     * Fetch real audience comment samples for a YouTube video via Apify.
     *
     * @return array<int, string>
     */
    protected function fetchYoutubeComments(string $token, string $url): array
    {
        try {
            $runResponse = Http::withToken($token)
                ->timeout(50)
                ->post("{$this->apifyBase}/acts/streamers~youtube-comments-scraper/runs?waitForFinish=45", [
                    'startUrls' => [['url' => $url]],
                    'maxComments' => 25,
                ]);

            if (! $runResponse->successful()) {
                return [];
            }

            $runData = $runResponse->json('data') ?? $runResponse->json();
            $status = strtoupper((string) ($runData['status'] ?? ''));
            $datasetId = $runData['defaultDatasetId'] ?? null;

            if ($status !== 'SUCCEEDED' || empty($datasetId)) {
                return [];
            }

            $items = Http::withToken($token)
                ->timeout(15)
                ->get("{$this->apifyBase}/datasets/{$datasetId}/items", ['limit' => 25])
                ->json();

            if (! is_array($items)) {
                return [];
            }

            $samples = [];
            foreach ($items as $c) {
                if (! is_array($c)) {
                    continue;
                }
                $text = $c['comment'] ?? $c['text'] ?? $c['content'] ?? null;
                if (is_string($text) && trim($text) !== '') {
                    $samples[] = trim($text);
                }
            }

            return array_slice($samples, 0, 25);
        } catch (Throwable $e) {
            Log::warning("Failed fetching YouTube comments for {$url}: {$e->getMessage()}");
            return [];
        }
    }

    /**
     * Extract clean spoken transcript text from Apify subtitle/transcript fields.
     *
     * @param  array<string, mixed>  $item
     */
    protected function extractTranscript(array $item): ?string
    {
        $raw = null;

        if (! empty($item['subtitles']) && is_array($item['subtitles'])) {
            foreach ($item['subtitles'] as $sub) {
                if (is_array($sub)) {
                    $candidate = $sub['srt'] ?? $sub['vtt'] ?? $sub['text'] ?? null;
                    if (is_string($candidate) && trim($candidate) !== '') {
                        $raw = $candidate;
                        break;
                    }
                } elseif (is_string($sub) && trim($sub) !== '') {
                    $raw = $sub;
                    break;
                }
            }
        } elseif (is_string($item['subtitles'] ?? null) && trim($item['subtitles']) !== '') {
            $raw = $item['subtitles'];
        } elseif (is_string($item['transcript'] ?? null) && trim($item['transcript']) !== '') {
            $raw = $item['transcript'];
        }

        if ($raw === null) {
            return null;
        }

        // Strip SRT/VTT cue numbers, timestamps, and HTML tags
        $cleaned = preg_replace('/^WEBVTT.*$/mi', '', $raw);
        $cleaned = preg_replace('/^\d+\s*$/m', '', (string) $cleaned);
        $cleaned = preg_replace('/\d{2}:\d{2}:\d{2}[.,]\d{3}\s*-->\s*\d{2}:\d{2}:\d{2}[.,]\d{3}.*$/m', '', (string) $cleaned);
        $cleaned = strip_tags((string) $cleaned);
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);
        $cleaned = trim((string) $cleaned);

        return $cleaned !== '' ? mb_substr($cleaned, 0, 3000) : null;
    }
}
