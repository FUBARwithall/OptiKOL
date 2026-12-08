<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Kol;
use App\Models\LlmEvaluation;
use App\Services\Llm\LlmManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class KolRecommendationService
{
    /**
     * Dapatkan rekomendasi paket KOL cerdas (Hybrid: Algoritmik + Gemini AI)
     *
     * @param Campaign $campaign
     * @param array $options
     * @return array
     */
    public function getRecommendations(Campaign $campaign, array $options = []): array
    {
        $campaign->loadMissing(['products', 'campaignKols.kol']);

        // 1. Ambil ID KOL yang sudah ada di kampanye ini (agar tidak duplikasi)
        $existingKolIds = $campaign->campaignKols->pluck('kol_id')->all();

        // 2. Query kandidat KOL aktif yang belum ditugaskan dan memiliki rate card valid (parent atau per-platform)
        $targetPlatforms = $this->normalizePlatformFilter($options['platform'] ?? null);
        $singlePlatform = count($targetPlatforms) === 1 ? $targetPlatforms[0] : null;

        $candidatesQuery = Kol::with(['personas', 'products', 'socials.contents'])
            ->where('is_active', true)
            ->where(function ($q) use ($targetPlatforms) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('rate_card')->where('rate_card', '>', 0);
                })->orWhereHas('socials', function ($sq) use ($targetPlatforms) {
                    $sq->whereNotNull('rate_card')->where('rate_card', '>', 0);
                    if (!empty($targetPlatforms)) {
                        $placeholders = implode(',', array_fill(0, count($targetPlatforms), '?'));
                        $sq->whereRaw("LOWER(platform) IN ({$placeholders})", $targetPlatforms);
                    }
                });
            })
            ->whereNotIn('id', $existingKolIds);

        // Filter Platform jika dipilih (mendukung multi-select)
        if (!empty($targetPlatforms)) {
            $candidatesQuery->whereHas('socials', function ($q) use ($targetPlatforms) {
                $placeholders = implode(',', array_fill(0, count($targetPlatforms), '?'));
                $q->whereRaw("LOWER(platform) IN ({$placeholders})", $targetPlatforms);
            });
        }

        $candidates = $candidatesQuery->get();

        // Filter Tier berdasarkan metrik efektif (per-platform jika dipilih, atau tier KOL agregat)
        $allowedTiers = $this->normalizeTierFilter($options['tier'] ?? null);
        if (!empty($allowedTiers)) {
            $candidates = $candidates->filter(function (Kol $kol) use ($targetPlatforms, $allowedTiers) {
                $metrics = $this->resolveMetricsForPlatform($kol, $targetPlatforms);
                return $metrics['tier'] !== null && in_array($metrics['tier'], $allowedTiers, true);
            })->values();
        }

        if ($candidates->isEmpty()) {
            return [
                'has_candidates' => false,
                'message' => 'Tidak ada kandidat KOL aktif yang cocok dengan kriteria filter (platform, tier, atau rate card) yang belum ditugaskan ke kampanye ini.',
                'candidates' => [],
                'bundle' => [],
                'metrics' => [
                    'total_cost' => 0,
                    'total_views' => 0,
                    'remaining_budget' => (float) $campaign->budget,
                    'bundle_cpm' => 0,
                ],
                'ai_rationale' => null,
            ];
        }

        // 3. Kalkulasi Skor & Metrik Efektif untuk masing-masing kandidat
        $scoredCandidates = $candidates->map(function (Kol $kol) use ($campaign, $options, $targetPlatforms) {
            $effective = $this->resolveMetricsForPlatform($kol, $targetPlatforms);
            $scores = $this->calculateKolScore($kol, $campaign, $options);
            return [
                'kol' => $kol,
                'scores' => $scores,
                'total_score' => $scores['total'],
                'effective_metrics' => $effective,
            ];
        })->filter(fn ($item) => $item['effective_metrics']['rate_card'] > 0)
            ->sort(function ($a, $b) {
                $cmp = $b['total_score'] <=> $a['total_score'];
                if ($cmp !== 0) {
                    return $cmp;
                }
                // Tie-breaker: lebih tinggi rasio views-per-rupiah lebih diutamakan
                $effA = $a['effective_metrics']['rate_card'] > 0
                    ? $a['effective_metrics']['avg_views'] / $a['effective_metrics']['rate_card']
                    : 0;
                $effB = $b['effective_metrics']['rate_card'] > 0
                    ? $b['effective_metrics']['avg_views'] / $b['effective_metrics']['rate_card']
                    : 0;
                return $effB <=> $effA;
            })->values();

        // 4. Knapsack 0/1 Bundling berdasarkan Anggaran Terpilih / Sisa Pagu
        $allocatedBudget = (float) $campaign->campaignKols->sum('agreed_rate');
        $campaignBudget = (float) $campaign->budget;
        $defaultAvailable = max(0, $campaignBudget - $allocatedBudget);

        $availableBudget = isset($options['budget_cap']) && (float) $options['budget_cap'] > 0
            ? (float) $options['budget_cap']
            : $defaultAvailable;

        $maxBundle = !empty($options['max_bundle']) ? (int) $options['max_bundle'] : 5;
        $bundle = $this->selectBundle($scoredCandidates, $availableBudget, $maxBundle);

        // 5. Hitung Metrik Proyeksi Paket menggunakan metrik efektif (spesifik platform jika difilter)
        $totalCost = (float) collect($bundle)->sum(fn ($item) => (float) ($item['effective_metrics']['rate_card'] ?? $item['kol']->rate_card));
        $totalViews = (int) collect($bundle)->sum(fn ($item) => (int) ($item['effective_metrics']['avg_views'] ?? 0));

        $remainingBudget = $availableBudget - $totalCost;
        $bundleCpm = $totalViews > 0 ? round(($totalCost / $totalViews) * 1000, 2) : 0;

        // 6. Integrasi AI / Fallback Strategis
        $aiRationale = $this->generateAiRationale($campaign, $bundle, [
            'total_cost' => $totalCost,
            'total_views' => $totalViews,
            'remaining_budget' => $remainingBudget,
            'bundle_cpm' => $bundleCpm,
        ], $options);

        return [
            'has_candidates' => true,
            'message' => null,
            'candidates' => $scoredCandidates->all(),
            'bundle' => $bundle,
            'metrics' => [
                'total_cost' => $totalCost,
                'total_views' => $totalViews,
                'available_budget' => $availableBudget,
                'remaining_budget' => $remainingBudget,
                'bundle_cpm' => $bundleCpm,
            ],
            'ai_rationale' => $aiRationale,
        ];
    }

    /**
     * Normalisasi filter platform (string|array|null -> array lowercase)
     */
    protected function normalizePlatformFilter(string|array|null $platform): array
    {
        if (empty($platform) || $platform === 'all') {
            return [];
        }

        $items = is_array($platform) ? $platform : [$platform];

        return array_values(array_unique(array_filter(array_map(
            fn ($p) => mb_strtolower(trim((string) $p)),
            $items
        ), fn ($p) => $p !== '' && $p !== 'all')));
    }

    /**
     * Normalisasi filter tier (string|array|null -> daftar tier eksplisit)
     */
    protected function normalizeTierFilter(string|array|null $tier): array
    {
        if (empty($tier) || $tier === 'all') {
            return [];
        }

        $items = is_array($tier) ? $tier : [$tier];
        $expanded = [];

        foreach ($items as $item) {
            $t = mb_strtolower(trim((string) $item));
            if ($t === '' || $t === 'all') {
                continue;
            }
            $group = match ($t) {
                'nano_micro' => ['nano', 'micro_b', 'micro_a'],
                'middle_macro' => ['middle_b', 'middle_a', 'macro_b', 'macro_a'],
                'mega_group' => ['mega', 'super_mega'],
                default => [$t],
            };
            foreach ($group as $g) {
                $expanded[] = $g;
            }
        }

        return array_values(array_unique($expanded));
    }

    /**
     * Resolve metrik efektif KOL (spesifik platform jika difilter, atau agregat KOL)
     */
    public function resolveMetricsForPlatform(Kol $kol, string|array|null $platform = null): array
    {
        $targetPlatforms = $this->normalizePlatformFilter($platform);

        $matchingSocials = !empty($targetPlatforms)
            ? $kol->socials->filter(fn ($s) => in_array(mb_strtolower((string) $s->platform), $targetPlatforms, true))
            : collect();

        if ($matchingSocials->count() === 1) {
            $social = $matchingSocials->first();
            $rateCard = ($social->rate_card !== null && (float) $social->rate_card > 0)
                ? (float) $social->rate_card
                : (float) ($kol->rate_card ?? 0);
            $avgViews = (float) ($social->avg_views ?? 0);
            $er = (float) ($social->engagement_rate ?? 0);
            $followers = (int) ($social->follower_count ?? 0);
            $tier = $followers > 0 ? Kol::determineTier($followers) : $kol->tier;

            $cpmCalculated = $social->cpm_calculated !== null && (float) $social->cpm_calculated > 0
                ? (float) $social->cpm_calculated
                : (($rateCard > 0 && $avgViews > 0) ? round(($rateCard / $avgViews) * 1000, 2) : null);
            $cpmStatus = $social->cpm_status
                ?? ($cpmCalculated !== null ? Kol::determineCpmStatus($cpmCalculated) : null);

            return [
                'platform' => $social->platform,
                'rate_card' => $rateCard,
                'avg_views' => $avgViews,
                'cpm_calculated' => $cpmCalculated,
                'cpm_status' => $cpmStatus,
                'engagement_rate' => $er,
                'follower_count' => $followers > 0 ? $followers : (int) $kol->follower_count,
                'tier' => $tier,
            ];
        }

        if ($matchingSocials->count() > 1) {
            $avgSocialRate = (float) $matchingSocials->where('rate_card', '>', 0)->avg('rate_card');
            $rateCard = (float) ($kol->rate_card ?? 0) > 0 ? (float) $kol->rate_card : $avgSocialRate;
            $avgViews = (float) $matchingSocials->sum('avg_views');
            $er = (float) $matchingSocials->avg('engagement_rate');
            $followers = (int) $matchingSocials->sum('follower_count');
            $tier = $followers > 0 ? Kol::determineTier($followers) : $kol->tier;

            $cpmCalculated = ($rateCard > 0 && $avgViews > 0)
                ? round(($rateCard / $avgViews) * 1000, 2)
                : null;
            $cpmStatus = $cpmCalculated !== null ? Kol::determineCpmStatus($cpmCalculated) : null;

            return [
                'platform' => implode(',', $targetPlatforms),
                'rate_card' => $rateCard,
                'avg_views' => $avgViews,
                'cpm_calculated' => $cpmCalculated,
                'cpm_status' => $cpmStatus,
                'engagement_rate' => $er,
                'follower_count' => $followers > 0 ? $followers : (int) $kol->follower_count,
                'tier' => $tier,
            ];
        }

        $rateCard = (float) ($kol->rate_card ?? 0);
        if ($rateCard <= 0 && $kol->socials->isNotEmpty()) {
            $rateCard = (float) $kol->socials->where('rate_card', '>', 0)->avg('rate_card');
        }

        $avgViews = (float) $kol->aggregate_avg_views;
        if ($avgViews <= 0 && $kol->socials->isNotEmpty()) {
            $avgViews = (float) $kol->socials->sum('avg_views');
        }

        $er = (float) $kol->aggregate_engagement_rate;
        if ($er <= 0 && $kol->socials->isNotEmpty()) {
            $er = (float) $kol->socials->avg('engagement_rate');
        }

        $cpmCalculated = $kol->cpm_calculated !== null && (float) $kol->cpm_calculated > 0
            ? (float) $kol->cpm_calculated
            : (($rateCard > 0 && $avgViews > 0) ? round(($rateCard / $avgViews) * 1000, 2) : null);
        $cpmStatus = $kol->cpm_status
            ?? ($cpmCalculated !== null ? Kol::determineCpmStatus($cpmCalculated) : null);

        return [
            'platform' => 'all',
            'rate_card' => $rateCard,
            'avg_views' => $avgViews,
            'cpm_calculated' => $cpmCalculated,
            'cpm_status' => $cpmStatus,
            'engagement_rate' => $er,
            'follower_count' => (int) $kol->follower_count,
            'tier' => $kol->tier,
        ];
    }

    /**
     * Hitung Skor Multi-Kriteria untuk Satu KOL
     * Formula: S_total = (0.35 * S_persona) + (0.35 * S_cpm) + (0.20 * S_perf) + (0.10 * S_rehire)
     */
    public function calculateKolScore(Kol $kol, Campaign $campaign, array $options = []): array
    {
        $metrics = $this->resolveMetricsForPlatform($kol, $options['platform'] ?? null);

        // 1. S_persona (Bobot 35%)
        $personaScore = $this->computePersonaScore($kol, $campaign);

        // 2. S_cpm (Bobot 35%)
        $cpmScore = match ($metrics['cpm_status']) {
            'worth_it' => 100,
            'bagus' => 85,
            'ok' => 65,
            'perlu_diperbaiki' => 35,
            'gagal' => 10,
            default => 55, // Netral jika data CPM belum terkumpul
        };

        // 3. S_perf (Bobot 20%): Prioritas 1. View (40%) > 2. Likes (25%) > 3. Comment (15%) > 4. Saves (12%) > 5. Shares (8%)
        $perfResult = $this->computePerformanceScore($kol, $options['platform'] ?? null, $metrics);
        $perfScore = $perfResult['score'];

        // 4. S_rehire (Bobot 10%): Evaluasi historis LLM audit
        $rehireScore = $this->computeRehireScore($kol);

        $total = round(
            (0.35 * $personaScore) +
            (0.35 * $cpmScore) +
            (0.20 * $perfScore) +
            (0.10 * $rehireScore),
            1
        );

        return [
            'total' => $total,
            'persona' => $personaScore,
            'cpm' => $cpmScore,
            'performance' => $perfScore,
            'rehire' => $rehireScore,
            'content_breakdown' => $perfResult['breakdown'],
        ];
    }

    /**
     * Hitung Skor Performa Konten berdasarkan prioritas klien:
     * 1. View (40%) > 2. Likes (25%) > 3. Comment (15%) > 4. Saves (12%) > 5. Shares (8%)
     * Fallback ke Engagement Rate jika belum ada sampel video (kol_social_contents).
     */
    protected function computePerformanceScore(Kol $kol, string|array|null $platform, array $effectiveMetrics): array
    {
        $targetPlatforms = $this->normalizePlatformFilter($platform);
        $matchingSocials = !empty($targetPlatforms)
            ? $kol->socials->filter(fn ($s) => in_array(mb_strtolower((string) $s->platform), $targetPlatforms, true))
            : $kol->socials;

        $contents = $matchingSocials->flatMap(fn ($s) => $s->contents);

        if ($contents->isNotEmpty()) {
            $count = $contents->count();
            $avgViews = (float) $contents->avg('views');
            if ($avgViews <= 0) {
                $avgViews = (float) ($effectiveMetrics['avg_views'] ?? 0);
            }
            $avgLikes = (float) $contents->avg('likes');
            $avgComments = (float) $contents->avg('comments_count');
            $avgSaves = (float) $contents->sum(fn ($c) => $c->saves) / $count;
            $avgShares = (float) $contents->avg('shares');

            // 1. View (40%)
            $viewScore = match (true) {
                $avgViews >= 500000 => 100.0,
                $avgViews >= 100000 => 85.0,
                $avgViews >= 50000 => 70.0,
                $avgViews >= 10000 => 55.0,
                $avgViews > 0 => 35.0,
                default => 10.0,
            };

            // 2. Likes (25%) - rasio likes per views (%)
            $likeRate = $avgViews > 0 ? ($avgLikes / $avgViews) * 100 : 0.0;
            $likeScore = match (true) {
                $likeRate >= 5.0 => 100.0,
                $likeRate >= 3.0 => 85.0,
                $likeRate >= 1.5 => 70.0,
                $likeRate >= 0.5 => 50.0,
                $likeRate > 0 => 30.0,
                default => 10.0,
            };

            // 3. Comment (15%) - rasio komentar per views (%)
            $commentRate = $avgViews > 0 ? ($avgComments / $avgViews) * 100 : 0.0;
            $commentScore = match (true) {
                $commentRate >= 0.5 => 100.0,
                $commentRate >= 0.2 => 85.0,
                $commentRate >= 0.1 => 70.0,
                $commentRate >= 0.03 => 50.0,
                $commentRate > 0 => 30.0,
                default => 10.0,
            };

            // 4. Saves (12%) - rasio saves/bookmark per views (%)
            $saveRate = $avgViews > 0 ? ($avgSaves / $avgViews) * 100 : 0.0;
            $saveScore = match (true) {
                $saveRate >= 1.0 => 100.0,
                $saveRate >= 0.5 => 85.0,
                $saveRate >= 0.2 => 70.0,
                $saveRate >= 0.05 => 50.0,
                $saveRate > 0 => 30.0,
                default => 10.0,
            };

            // 5. Shares (8%) - rasio shares per views (%)
            $shareRate = $avgViews > 0 ? ($avgShares / $avgViews) * 100 : 0.0;
            $shareScore = match (true) {
                $shareRate >= 0.5 => 100.0,
                $shareRate >= 0.2 => 85.0,
                $shareRate >= 0.1 => 70.0,
                $shareRate >= 0.02 => 50.0,
                $shareRate > 0 => 30.0,
                default => 10.0,
            };

            $score = round(
                (0.40 * $viewScore) +
                (0.25 * $likeScore) +
                (0.15 * $commentScore) +
                (0.12 * $saveScore) +
                (0.08 * $shareScore),
                1
            );

            return [
                'score' => $score,
                'breakdown' => [
                    'has_contents' => true,
                    'avg_views' => (int) round($avgViews),
                    'avg_likes' => (int) round($avgLikes),
                    'avg_comments' => (int) round($avgComments),
                    'avg_saves' => (int) round($avgSaves),
                    'avg_shares' => (int) round($avgShares),
                ],
            ];
        }

        // Fallback: Engagement Rate (saat sampel video kol_social_contents belum tersedia)
        $er = (float) ($effectiveMetrics['engagement_rate'] ?? 0);
        if ($er >= 4.0) {
            $fallbackScore = 100;
        } elseif ($er >= 3.0) {
            $fallbackScore = 85;
        } elseif ($er >= 2.0) {
            $fallbackScore = 70;
        } elseif ($er >= 1.0) {
            $fallbackScore = 50;
        } else {
            $fallbackScore = 30;
        }

        return [
            'score' => $fallbackScore,
            'breakdown' => [
                'has_contents' => false,
                'avg_views' => (int) round((float) ($effectiveMetrics['avg_views'] ?? 0)),
                'avg_likes' => 0,
                'avg_comments' => 0,
                'avg_saves' => 0,
                'avg_shares' => 0,
            ],
        ];
    }

    /**
     * Hitung kesesuaian persona & produk KOL terhadap kampanye
     */
    protected function computePersonaScore(Kol $kol, Campaign $campaign): float
    {
        $kolPersonaNames = $kol->personas->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $kolPersonaCats = $kol->personas->pluck('category')->filter()->map(fn ($c) => mb_strtolower($c))->all();
        $kolProductNames = $kol->products->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $kolProductCats = $kol->products->pluck('category')->filter()->map(fn ($c) => mb_strtolower($c))->all();

        $campaignProductNames = $campaign->products->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $campaignProductCats = $campaign->products->pluck('category')->filter()->map(fn ($c) => mb_strtolower($c))->all();
        $campaignProductDescs = $campaign->products->pluck('description')->filter()->map(fn ($d) => mb_strtolower($d))->implode(' ');

        $textToMatch = mb_strtolower(trim(($campaign->name ?? '') . ' ' . ($campaign->objective ?? '') . ' ' . $campaignProductDescs));

        $matchPoints = 0;

        // Cek irisan produk langsung
        $productOverlap = array_intersect($kolProductNames, $campaignProductNames);
        if (!empty($productOverlap)) {
            $matchPoints += 3;
        }

        // Cek irisan kategori produk yang biasa diulas KOL
        $catOverlap = array_intersect($kolProductCats, $campaignProductCats);
        if (!empty($catOverlap)) {
            $matchPoints += 1;
        }

        // Cek persona (nama & kategori) yang cocok dengan deskripsi/nama/produk kampanye
        foreach ($kolPersonaNames as $persona) {
            if ($persona !== '' && str_contains($textToMatch, $persona)) {
                $matchPoints += 2;
            }
            foreach ($campaignProductCats as $cat) {
                if ($cat !== '' && (str_contains($persona, $cat) || str_contains($cat, $persona))) {
                    $matchPoints += 1;
                }
            }
        }

        foreach ($kolPersonaCats as $pCat) {
            if ($pCat !== '' && str_contains($textToMatch, $pCat)) {
                $matchPoints += 1;
            }
            foreach ($campaignProductCats as $cat) {
                if ($cat !== '' && (str_contains($pCat, $cat) || str_contains($cat, $pCat))) {
                    $matchPoints += 1;
                }
            }
        }

        if ($matchPoints >= 3) {
            return 100.0;
        } elseif ($matchPoints == 2) {
            return 80.0;
        } elseif ($matchPoints == 1) {
            return 60.0;
        }

        return !empty($kolPersonaNames) ? 45.0 : 25.0;
    }

    /**
     * Hitung rata-rata skor rehire dari evaluasi LLM sebelumnya
     */
    protected function computeRehireScore(Kol $kol): float
    {
        $evaluations = LlmEvaluation::whereHas('content.campaignKol', function ($q) use ($kol) {
            $q->where('kol_id', $kol->id);
        })->pluck('rehire_score');

        if ($evaluations->isNotEmpty()) {
            return round((float) $evaluations->avg(), 1);
        }

        // Nilai default netral untuk KOL baru
        return 70.0;
    }

    /**
     * Algoritma Knapsack 0/1 Terbatas (Bounded-Count Budget Optimization)
     * Memaksimalkan total skor SPK & efisiensi views dalam batas anggaran dan maxBundle.
     */
    protected function selectBundle(Collection $scoredCandidates, float $availableBudget, int $maxBundle = 5): array
    {
        $validCandidates = $scoredCandidates->filter(function ($candidate) {
            $rate = (float) ($candidate['effective_metrics']['rate_card'] ?? $candidate['kol']->rate_card);
            return $rate > 0;
        })->values();

        if ($validCandidates->isEmpty()) {
            return [];
        }

        // Jika budget = 0 atau belum ditentukan, pilih top kandidat sesuai urutan skor
        if ($availableBudget <= 0) {
            return $validCandidates->take($maxBundle)->all();
        }

        // Batasi ruang pencarian ke top 20 kandidat berdasarkan skor + efisiensi biaya agar DP/branch-and-bound cepat (<2ms)
        $pool = $validCandidates->take(20)->values()->all();
        $n = count($pool);

        $rates = [];
        $values = [];
        for ($i = 0; $i < $n; $i++) {
            $rates[$i] = (float) ($pool[$i]['effective_metrics']['rate_card'] ?? $pool[$i]['kol']->rate_card);
            $views = (float) ($pool[$i]['effective_metrics']['avg_views'] ?? 0);
            // Nilai utilitas: total_score + bonus kecil log(views) sebagai tie-breaker antar kombinasi skor setara
            $values[$i] = (float) $pool[$i]['total_score'] + ($views > 0 ? min(5.0, log10($views) * 0.5) : 0.0);
        }

        $bestValue = -1.0;
        $bestIndices = [];

        // Suffix max sum of top-k remaining values untuk pruning branch-and-bound
        $search = function (int $idx, int $pickedCount, float $spent, float $currentVal, array $picked) use (
            $n,
            $maxBundle,
            $availableBudget,
            $rates,
            $values,
            &$bestValue,
            &$bestIndices,
            &$search
        ) {
            if ($currentVal > $bestValue && $pickedCount > 0) {
                $bestValue = $currentVal;
                $bestIndices = $picked;
            }

            if ($idx >= $n || $pickedCount >= $maxBundle) {
                return;
            }

            // Optimistic upper bound: ambil nilai terbesar dari sisa kandidat sebanyak slot tersisa
            $slotsLeft = $maxBundle - $pickedCount;
            $remainingVals = [];
            for ($j = $idx; $j < $n; $j++) {
                if ($spent + $rates[$j] <= $availableBudget) {
                    $remainingVals[] = $values[$j];
                }
            }
            if (empty($remainingVals)) {
                return;
            }
            rsort($remainingVals);
            $upperBound = $currentVal + array_sum(array_slice($remainingVals, 0, $slotsLeft));
            if ($upperBound <= $bestValue) {
                return;
            }

            // Cabang 1: Pilih kandidat $idx jika muat di sisa budget
            if ($spent + $rates[$idx] <= $availableBudget) {
                $picked[] = $idx;
                $search($idx + 1, $pickedCount + 1, $spent + $rates[$idx], $currentVal + $values[$idx], $picked);
                array_pop($picked);
            }

            // Cabang 2: Lewati kandidat $idx
            $search($idx + 1, $pickedCount, $spent, $currentVal, $picked);
        };

        $search(0, 0, 0.0, 0.0, []);

        if (!empty($bestIndices)) {
            $bundle = [];
            foreach ($bestIndices as $idx) {
                $bundle[] = $pool[$idx];
            }
            // Urutkan bundle hasil optimasi berdasarkan skor tertinggi
            usort($bundle, fn ($a, $b) => $b['total_score'] <=> $a['total_score']);
            return $bundle;
        }

        // Edge case: Jika tidak ada satupun yang muat dalam sisa budget, ambil 1 top kandidat
        return [$validCandidates->first()];
    }

    /**
     * Hasilkan Narasi Strategis dengan Active LLM Provider (atau Fallback Deterministik Heuristik)
     */
    public function generateAiRationale(Campaign $campaign, array $bundle, array $metrics, array $options = []): array
    {
        if (empty($bundle)) {
            return $this->getEmptyRationale();
        }

        $llm = app(LlmManager::class);

        if ($llm->isConfigured()) {
            try {
                $aiResponse = $this->callLlmProvider($llm, $campaign, $bundle, $metrics, $options);
                if ($aiResponse) {
                    return $aiResponse;
                }
            } catch (Throwable $e) {
                Log::warning('LLM API call failed for KOL recommendation, using heuristic fallback: ' . $e->getMessage());
            }
        }

        // Deterministic Fallback Generator
        return $this->generateDeterministicRationale($campaign, $bundle, $metrics, $options);
    }

    /**
     * Panggil LLM Provider aktif melalui LlmManager
     */
    protected function callLlmProvider(LlmManager $llm, Campaign $campaign, array $bundle, array $metrics, array $options = []): ?array
    {
        $kolProfiles = array_map(function ($item, $idx) {
            $k = $item['kol'];
            $eff = $item['effective_metrics'] ?? [];
            return [
                'id' => $k->id,
                'name' => $k->name,
                'tier' => $eff['tier'] ?? $k->tier ?? 'micro',
                'cpm' => $eff['cpm_calculated'] ?? $k->cpm_calculated ?? 0,
                'cpm_status' => $eff['cpm_status'] ?? $k->cpm_status ?? 'unknown',
                'rate_card' => $eff['rate_card'] ?? $k->rate_card ?? 0,
                'score' => $item['total_score'],
                'personas' => $k->personas->pluck('name')->all(),
            ];
        }, $bundle, array_keys($bundle));

        $prompt = [
            'role' => 'system',
            'task' => 'Anda adalah Strategic Media Planner Senior untuk manajemen kampanye KOL.',
            'instruction' => 'Berdasarkan data kampanye, filter preferensi media, dan kombinasi kandidat KOL berikut, berikan ringkasan eksekutif strategi distribusi, tentukan peran strategis masing-masing kreator, dan berikan arahan angle kreatif brief SoW.',
            'campaign' => [
                'name' => $campaign->name,
                'objective' => $campaign->objective ?: 'Awareness dan pertimbangan produk kampanye',
                'budget' => (float) $campaign->budget,
                'products' => $campaign->products->pluck('name')->all(),
            ],
            'preferences' => [
                'target_platform' => $options['platform'] ?? 'all',
                'target_tier' => $options['tier'] ?? 'all',
            ],
            'bundle_summary' => $metrics,
            'selected_kols' => $kolProfiles,
            'output_format_schema' => [
                'executive_summary' => 'string ringkas (2-3 kalimat penjelasan mengapa paket ini efektif untuk kampanye)',
                'creative_angle' => 'string arahan hook konten dan angle visual produk kampanye',
                'strategic_roles' => [
                    [
                        'kol_id' => 'string matching kol id',
                        'role_title' => 'string (e.g. Hero Hook Creator / Social Proof Engine / Niche Converter)',
                        'role_rationale' => 'string alasan penempatan peran',
                    ]
                ]
            ]
        ];

        $res = $llm->generateJson(json_encode($prompt, JSON_UNESCAPED_UNICODE), 0.3);
        $parsed = $res['parsed'];

        if (isset($parsed['executive_summary']) && isset($parsed['strategic_roles'])) {
            $roleMap = [];
            foreach ($parsed['strategic_roles'] as $r) {
                if (!empty($r['kol_id'])) {
                    $roleMap[$r['kol_id']] = [
                        'title' => $r['role_title'] ?? 'Strategic Anchor',
                        'rationale' => $r['role_rationale'] ?? '',
                    ];
                }
            }

            return [
                'source' => $res['provider'],
                'provider_label' => $res['provider_label'],
                'model' => $res['model'],
                'executive_summary' => $parsed['executive_summary'],
                'creative_angle' => $parsed['creative_angle'] ?? 'Demonstrasi fitur dan nilai guna produk dalam aktivitas harian.',
                'roles' => $roleMap,
            ];
        }

        return null;
    }

    /**
     * Fallback Heuristik Deterministik
     */
    protected function generateDeterministicRationale(Campaign $campaign, array $bundle, array $metrics, array $options = []): array
    {
        $count = count($bundle);
        $productNames = $campaign->products->pluck('name')->implode(', ') ?: 'produk unggulan kampanye';
        $avgCpmFormatted = number_format($metrics['bundle_cpm'], 0, ',', '.');
        $viewsFormatted = number_format($metrics['total_views'], 0, ',', '.');

        $selectedPlatforms = $this->normalizePlatformFilter($options['platform'] ?? null);
        $platformLabel = !empty($selectedPlatforms)
            ? implode(', ', array_map('ucfirst', $selectedPlatforms))
            : null;

        $platformPrefix = $platformLabel !== null
            ? "pada platform {$platformLabel} "
            : '';

        $executiveSummary = "Kombinasi {$count} kreator {$platformPrefix}ini dirancang untuk memaksimalkan efisiensi anggaran kampanye {$campaign->name} dengan estimasi {$viewsFormatted} impresi dan rerata CPM Rp {$avgCpmFormatted}. Alokasi mendistribusikan penetrasi antara kreator jangkauan luas untuk daya tarik awal dan kreator segmen niche untuk kredibilitas fitur {$productNames}.";

        $creativeAngle = match (true) {
            $selectedPlatforms === ['tiktok'] => "Gunakan hook visual 3 detik pertama yang langsung memperlihatkan manfaat utama {$productNames} dengan audio trending dan CTA keranjang/link bio.",
            $selectedPlatforms === ['instagram'] => "Format Reels vertikal dengan storytelling visual yang menonjolkan keunggulan {$productNames} dalam skenario penggunaan sehari-hari serta CTA link bio.",
            $selectedPlatforms === ['youtube'] => "Review mendalam berdurasi terstruktur yang mengulas fitur, hasil pemakaian, dan nilai guna {$productNames} disertai tautan produk di deskripsi.",
            default => "Tekankan visual hook 3 detik pertama yang menampilkan demonstrasi nyata {$productNames} dan keunggulan utamanya sebelum mengarahkan audiens ke CTA kampanye.",
        };

        $roleTemplates = [
            0 => ['title' => 'Hero / Hook Anchor', 'desc' => 'Bertanggung jawab menjaring atensi teratas funnel dengan jangkauan audiens terluas.'],
            1 => ['title' => 'Social Proof Engine', 'desc' => 'Membangun validasi kualitas produk melalui review fungsional dan use-case nyata.'],
            2 => ['title' => 'Conversion Niche Multiplier', 'desc' => 'Menjangkau segmen persona spesifik dengan tingkat interaksi dan loyalitas tinggi.'],
            3 => ['title' => 'Value Amplification', 'desc' => "Memperkuat persepsi nilai dan relevansi {$productNames} dalam aktivitas target audiens."],
            4 => ['title' => 'Retargeting Advocate', 'desc' => 'Mendorong pertimbangan akhir audiens melalui call-to-action yang eksplisit.'],
        ];

        $roleMap = [];
        foreach ($bundle as $idx => $item) {
            $kolId = $item['kol']->id;
            $template = $roleTemplates[$idx % count($roleTemplates)];
            $roleMap[$kolId] = [
                'title' => $template['title'],
                'rationale' => $template['desc'],
            ];
        }

        return [
            'source' => 'heuristic',
            'executive_summary' => $executiveSummary,
            'creative_angle' => $creativeAngle,
            'roles' => $roleMap,
        ];
    }

    protected function getEmptyRationale(): array
    {
        return [
            'source' => 'none',
            'executive_summary' => 'Belum ada kombinasi KOL yang dapat dianalisis.',
            'creative_angle' => '—',
            'roles' => [],
        ];
    }
}
