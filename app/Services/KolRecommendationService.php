<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\Kol;
use App\Models\LlmEvaluation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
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

        // 2. Query kandidat KOL aktif yang belum ditugaskan dan memiliki rate card valid
        $candidatesQuery = Kol::with(['personas', 'products', 'socials'])
            ->where('is_active', true)
            ->whereNotNull('rate_card')
            ->where('rate_card', '>', 0)
            ->whereNotIn('id', $existingKolIds);

        // Filter Platform jika dipilih
        if (!empty($options['platform']) && $options['platform'] !== 'all') {
            $targetPlatform = mb_strtolower(trim($options['platform']));
            $candidatesQuery->whereHas('socials', function ($q) use ($targetPlatform) {
                $q->whereRaw('LOWER(platform) = ?', [$targetPlatform]);
            });
        }

        // Filter Tier jika dipilih
        if (!empty($options['tier']) && $options['tier'] !== 'all') {
            if ($options['tier'] === 'nano_micro') {
                $candidatesQuery->whereIn('tier', ['nano', 'micro_b', 'micro_a']);
            } elseif ($options['tier'] === 'middle_macro') {
                $candidatesQuery->whereIn('tier', ['middle_b', 'middle_a', 'macro_b', 'macro_a']);
            } elseif ($options['tier'] === 'mega') {
                $candidatesQuery->whereIn('tier', ['mega', 'super_mega']);
            } else {
                $candidatesQuery->where('tier', $options['tier']);
            }
        }

        $candidates = $candidatesQuery->get();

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

        // 3. Kalkulasi Skor untuk masing-masing kandidat
        $scoredCandidates = $candidates->map(function (Kol $kol) use ($campaign) {
            $scores = $this->calculateKolScore($kol, $campaign);
            return [
                'kol' => $kol,
                'scores' => $scores,
                'total_score' => $scores['total'],
            ];
        })->sortByDesc('total_score')->values();

        // 4. Knapsack Greedy Bundling berdasarkan Anggaran Terpilih / Sisa Pagu
        $allocatedBudget = (float) $campaign->campaignKols->sum('agreed_rate');
        $campaignBudget = (float) $campaign->budget;
        $defaultAvailable = max(0, $campaignBudget - $allocatedBudget);

        $availableBudget = isset($options['budget_cap']) && (float) $options['budget_cap'] > 0
            ? (float) $options['budget_cap']
            : $defaultAvailable;

        $maxBundle = !empty($options['max_bundle']) ? (int) $options['max_bundle'] : 5;
        $bundle = $this->selectBundle($scoredCandidates, $availableBudget, $maxBundle);

        // 5. Hitung Metrik Proyeksi Paket
        $totalCost = (float) collect($bundle)->sum(fn ($item) => (float) $item['kol']->rate_card);
        $totalViews = (int) collect($bundle)->sum(function ($item) {
            $kol = $item['kol'];
            $views = (float) $kol->aggregate_avg_views;
            if ($views <= 0 && $kol->socials->isNotEmpty()) {
                $views = (float) $kol->socials->sum('avg_views');
            }
            return (int) $views;
        });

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
     * Hitung Skor Multi-Kriteria untuk Satu KOL
     * Formula: S_total = (0.35 * S_persona) + (0.35 * S_cpm) + (0.20 * S_perf) + (0.10 * S_rehire)
     */
    public function calculateKolScore(Kol $kol, Campaign $campaign): array
    {
        // 1. S_persona (Bobot 35%)
        $personaScore = $this->computePersonaScore($kol, $campaign);

        // 2. S_cpm (Bobot 35%)
        $cpmScore = match ($kol->cpm_status) {
            'worth_it' => 100,
            'bagus' => 85,
            'ok' => 65,
            'perlu_diperbaiki' => 35,
            'gagal' => 10,
            default => 55, // Netral jika data CPM belum terkumpul
        };

        // 3. S_perf (Bobot 20%): Berdasarkan Engagement Rate
        $er = (float) $kol->aggregate_engagement_rate;
        if ($er <= 0 && $kol->socials->isNotEmpty()) {
            $er = (float) $kol->socials->avg('engagement_rate');
        }

        if ($er >= 4.0) {
            $perfScore = 100;
        } elseif ($er >= 3.0) {
            $perfScore = 85;
        } elseif ($er >= 2.0) {
            $perfScore = 70;
        } elseif ($er >= 1.0) {
            $perfScore = 50;
        } else {
            $perfScore = 30;
        }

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
        ];
    }

    /**
     * Hitung kesesuaian persona & produk KOL terhadap kampanye
     */
    protected function computePersonaScore(Kol $kol, Campaign $campaign): float
    {
        $kolPersonaNames = $kol->personas->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $kolProductNames = $kol->products->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $campaignProductNames = $campaign->products->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
        $campaignProductCats = $campaign->products->pluck('category')->filter()->map(fn ($c) => mb_strtolower($c))->all();

        $textToMatch = mb_strtolower(($campaign->name ?? '') . ' ' . ($campaign->objective ?? ''));

        $matchCount = 0;

        // Cek irisan produk langsung
        $productOverlap = array_intersect($kolProductNames, $campaignProductNames);
        if (!empty($productOverlap)) {
            $matchCount += 3;
        }

        // Cek persona yang cocok dengan deskripsi/nama kampanye
        foreach ($kolPersonaNames as $persona) {
            if (str_contains($textToMatch, $persona)) {
                $matchCount += 2;
            }
            foreach ($campaignProductCats as $cat) {
                if (str_contains($persona, $cat) || str_contains($cat, $persona)) {
                    $matchCount += 1;
                }
            }
        }

        if ($matchCount >= 3) {
            return 100.0;
        } elseif ($matchCount == 2) {
            return 80.0;
        } elseif ($matchCount == 1) {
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
     * Algoritma Knapsack Bundling (Greedy Optimization)
     */
    protected function selectBundle(Collection $scoredCandidates, float $availableBudget, int $maxBundle = 5): array
    {
        $bundle = [];
        $currentCost = 0;

        foreach ($scoredCandidates as $candidate) {
            if (count($bundle) >= $maxBundle) {
                break;
            }

            $rate = (float) $candidate['kol']->rate_card;
            if ($rate <= 0) {
                continue;
            }

            // Jika budget = 0 atau belum ditentukan, pilih top kandidat
            if ($availableBudget <= 0) {
                $bundle[] = $candidate;
                continue;
            }

            // Greedy fit dalam batas budget
            if (($currentCost + $rate) <= $availableBudget) {
                $bundle[] = $candidate;
                $currentCost += $rate;
            }
        }

        // Edge case: Jika tidak ada satupun yang muat dalam sisa budget, ambil 1 top kandidat
        if (empty($bundle) && $scoredCandidates->isNotEmpty()) {
            $bundle[] = $scoredCandidates->first();
        }

        return $bundle;
    }

    /**
     * Hasilkan Narasi Strategis dengan Gemini API (atau Fallback Deterministik Heuristik)
     */
    public function generateAiRationale(Campaign $campaign, array $bundle, array $metrics, array $options = []): array
    {
        if (empty($bundle)) {
            return $this->getEmptyRationale();
        }

        $apiKey = AppSetting::get('gemini_api_key');

        if (!empty($apiKey)) {
            try {
                $aiResponse = $this->callGeminiApi($apiKey, $campaign, $bundle, $metrics, $options);
                if ($aiResponse) {
                    return $aiResponse;
                }
            } catch (Throwable $e) {
                Log::warning('Gemini API call failed for KOL recommendation, using heuristic fallback: ' . $e->getMessage());
            }
        }

        // Deterministic Fallback Generator
        return $this->generateDeterministicRationale($campaign, $bundle, $metrics, $options);
    }

    /**
     * Panggil Google Gemini API
     */
    protected function callGeminiApi(string $apiKey, Campaign $campaign, array $bundle, array $metrics, array $options = []): ?array
    {
        $kolProfiles = array_map(function ($item, $idx) {
            $k = $item['kol'];
            return [
                'id' => $k->id,
                'name' => $k->name,
                'tier' => $k->tier ?? 'micro',
                'cpm' => $k->cpm_calculated ?? 0,
                'cpm_status' => $k->cpm_status ?? 'unknown',
                'rate_card' => $k->rate_card ?? 0,
                'score' => $item['total_score'],
                'personas' => $k->personas->pluck('name')->all(),
            ];
        }, $bundle, array_keys($bundle));

        $prompt = [
            'role' => 'system',
            'task' => 'Anda adalah Strategic Media Planner Senior untuk PT Torch Global Indonesia (brand travel gear & apparel modern Bandung).',
            'instruction' => 'Berdasarkan data kampanye, filter preferensi media, dan kombinasi kandidat KOL berikut, berikan ringkasan eksekutif strategi distribusi, tentukan peran strategis masing-masing kreator, dan berikan arahan angle kreatif brief SoW.',
            'campaign' => [
                'name' => $campaign->name,
                'objective' => $campaign->objective ?: 'Awareness dan pertimbangan produk Torch',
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
                'executive_summary' => 'string ringkas (2-3 kalimat penjelasan mengapa paket ini efektif untuk Torch)',
                'creative_angle' => 'string arahan hook konten dan angle visual produk Torch',
                'strategic_roles' => [
                    [
                        'kol_id' => 'string matching kol id',
                        'role_title' => 'string (e.g. Hero Hook Creator / Social Proof Engine / Niche Converter)',
                        'role_rationale' => 'string alasan penempatan peran',
                    ]
                ]
            ]
        ];

        $response = Http::timeout(8)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-3-flash-preview:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => json_encode($prompt, JSON_UNESCAPED_UNICODE)]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.3,
                ],
            ]);

        if ($response->successful()) {
            $data = $response->json();
            $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if ($text) {
                $parsed = json_decode($text, true);
                if (isset($parsed['executive_summary']) && isset($parsed['strategic_roles'])) {
                    // Map roles by kol_id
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
                        'source' => 'gemini',
                        'executive_summary' => $parsed['executive_summary'],
                        'creative_angle' => $parsed['creative_angle'] ?? 'Demonstrasi ketahanan dan kepraktisan fitur produk Torch dalam aktivitas harian.',
                        'roles' => $roleMap,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Fallback Heuristik Deterministik
     */
    protected function generateDeterministicRationale(Campaign $campaign, array $bundle, array $metrics, array $options = []): array
    {
        $count = count($bundle);
        $productNames = $campaign->products->pluck('name')->implode(', ') ?: 'produk unggulan Torch';
        $avgCpmFormatted = number_format($metrics['bundle_cpm'], 0, ',', '.');
        $viewsFormatted = number_format($metrics['total_views'], 0, ',', '.');

        $platformPrefix = !empty($options['platform']) && $options['platform'] !== 'all'
            ? 'pada platform ' . ucfirst($options['platform']) . ' '
            : '';

        $executiveSummary = "Kombinasi {$count} kreator {$platformPrefix}ini dirancang untuk memaksimalkan efisiensi anggaran kampanye {$campaign->name} dengan estimasi {$viewsFormatted} impresi dan rerata CPM Rp {$avgCpmFormatted}. Alokasi mendistribusikan penetrasi antara kreator jangkauan luas untuk daya tarik awal dan kreator segmen niche untuk kredibilitas fitur {$productNames}.";

        $creativeAngle = !empty($options['platform']) && $options['platform'] === 'tiktok'
            ? "Gunakan audio trending dan visual hook 'unboxing 3 detik' yang memperlihatkan ketahanan resleting & kompartemen tas Torch sebelum CTA keranjang kuning/link bio."
            : (!empty($options['platform']) && $options['platform'] === 'instagram'
                ? "Format Reels vertikal dengan color grading clean & gaya 'What is in my bag' untuk menonjolkan estetika outfit traveling modern Torch."
                : "Tekankan visual hook 'unboxing & daily stress-test' di 3 detik pertama dengan menyorot ketahanan material dan kompartemen pintar Torch sebelum mengarahkan audiens ke kode promo kampanye.");

        $roleTemplates = [
            0 => ['title' => 'Hero / Hook Anchor', 'desc' => 'Bertanggung jawab menjaring atensi teratas funnel dengan jangkauan audiens terluas.'],
            1 => ['title' => 'Social Proof Engine', 'desc' => 'Membangun validasi kualitas produk melalui review fungsional dan use-case nyata.'],
            2 => ['title' => 'Conversion Niche Multiplier', 'desc' => 'Menjangkau segmen persona spesifik dengan tingkat interaksi dan loyalitas tinggi.'],
            3 => ['title' => 'Value Amplification', 'desc' => 'Memperkuat persepsi kepraktisan tas/apparel Torch untuk mobilitas tinggi.'],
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
