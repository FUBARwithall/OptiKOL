<?php

namespace App\Services\Analytics;

use App\Models\Content;
use App\Models\LlmEvaluation;
use App\Services\Llm\LlmManager;
use Illuminate\Support\Facades\Log;
use Throwable;

class LlmAuditService
{
    /**
     * Evaluate a published Content record using the active LLM provider.
     *
     * @return array{success: bool, message: string, evaluation: ?LlmEvaluation}
     */
    public function evaluateContent(Content $content): array
    {
        $llm = app(LlmManager::class);

        if (! $llm->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Provider & model AI belum dipilih. Silakan atur API Key, klik Ping & Muat Model, lalu pilih model di Pengaturan API.',
                'evaluation' => null,
            ];
        }

        $content->loadMissing([
            'campaignKol.campaign.products',
            'campaignKol.kol',
            'campaignKol.submissions',
            'campaignTask.campaignKol.campaign',
            'videoSubmission',
            'metrics',
        ]);

        $deal = $content->campaignKol;
        $task = $content->campaignTask;
        $campaign = $deal?->campaign;
        $kol = $deal?->kol;
        $metric = $content->metrics->sortByDesc('created_at')->first();
        if (! $metric) {
            return [
                'success' => false,
                'message' => 'Konten belum di-scrape di H+7 Auto Tracker. Jalankan scrape terlebih dahulu agar metrik & komentar asli tersedia.',
                'evaluation' => null,
            ];
        }

        $latestSub = $content->videoSubmission
            ?? ($task ? $task->submissions()->orderByDesc('version')->first() : null)
            ?? $deal?->submissions?->sortByDesc('version')->first();
        $effectiveSow = $task
            ? $task->effectiveBrief()
            : ($deal?->sow_content ?: ($campaign?->sow ?: 'Tidak ada SoW tertulis.'));
        $rawApify = is_array($metric?->raw_apify_data) ? $metric->raw_apify_data : [];

        $scrapedTitle = $rawApify['title'] ?? null;
        $scrapedDescription = $rawApify['text'] ?? $rawApify['caption'] ?? $rawApify['description'] ?? null;
        $scrapedTranscript = $rawApify['extracted_transcript'] ?? null;
        $scrapedAuthor = $rawApify['channelName']
            ?? $rawApify['ownerUsername']
            ?? ($rawApify['authorMeta']['name'] ?? null);

        $prompt = [
            'role' => 'Anda adalah Senior Influencer Marketing Auditor.',
            'task' => 'Evaluasi performa konten KOL pasca-tayang H+7 berdasarkan brief kampanye (SoW), metadata & transkrip konten LIVE hasil scraping, metrik aktual, dan sampel komentar audiens.',
            'strict_evaluation_rules' => [
                'Evaluasi HANYA berdasarkan poin yang benar-benar diminta di campaign.sow dan campaign.objective. Jangan menghukum kreator atas hal yang tidak diminta di brief (misal: jangan menuntut kode promo atau penyebutan brand di judul/caption jika SoW bersifat soft-selling / organic placement).',
                'Gunakan bukti nyata konten LIVE secara menyeluruh: scraped_transcript (ucapan/audio dalam video), scraped_title, scraped_description, comments_sample (reaksi atau pertanyaan audiens tentang produk), dan scraped_author — utamakan bukti LIVE dibanding caption_draft_internal.',
                'Untuk konten soft-selling/low-profile, keberadaan pembahasan produk di scraped_transcript atau pertanyaan audiens mengenai produk di comments_sample merupakan bukti valid.',
                'Jika konten LIVE sama sekali tidak berkaitan dengan produk/kategori kampanye maupun SoW (baik di transkrip, judul, deskripsi, maupun komentar audiens — misal liputan berita atau topik lain), WAJIB tandai passed: false pada checkpoint terkait dan berikan brief_compliance_score serta rehire_score rendah (0-20).',
            ],
            'campaign' => [
                'name' => $campaign?->name ?? 'Non-Campaign',
                'objective' => $campaign?->objective ?? '-',
                'sow' => $effectiveSow,
                'task_title' => $task?->title,
                'task_content_type' => $task?->contentTypeLabel(),
                'products' => $campaign?->products?->pluck('name')->values()->all() ?? [],
            ],
            'content' => [
                'kol_name' => $kol?->name ?? 'Kreator',
                'platform' => $content->platform,
                'content_url' => $content->content_url,
                'scraped_author' => $scrapedAuthor,
                'scraped_title' => $scrapedTitle,
                'scraped_description' => $scrapedDescription ? mb_substr((string) $scrapedDescription, 0, 1500) : null,
                'scraped_transcript' => $scrapedTranscript,
                'caption_draft_internal' => $latestSub?->caption_draft ?? '-',
            ],
            'metrics' => $metric ? [
                'views' => (int) $metric->views,
                'likes' => (int) $metric->likes,
                'comments_count' => (int) $metric->comments_count,
                'shares' => (int) $metric->shares,
                'engagement_rate' => (float) $metric->engagement_rate,
                'comments_sample' => $metric->comments_sample ?? [],
            ] : null,
            'output_schema' => [
                'sentiment_result' => [
                    'positive' => 'integer 0-100',
                    'neutral' => 'integer 0-100',
                    'negative' => 'integer 0-100',
                    'spam' => 'integer 0-100 (total keempat nilai harus 100)',
                ],
                'brief_compliance_score' => 'number 0-100',
                'brief_compliance_details' => [
                    [
                        'criterion' => 'string poin evaluasi dari SoW/brief kampanye',
                        'passed' => 'boolean',
                        'notes' => 'string alasan singkat',
                    ],
                ],
                'rehire_score' => 'number 0-100',
                'rehire_narrative' => 'string ringkas 2-3 kalimat rekomendasi rehire dalam Bahasa Indonesia',
            ],
        ];

        try {
            $res = $llm->generateJson(json_encode($prompt, JSON_UNESCAPED_UNICODE), 0.2);
            $parsed = $res['parsed'];
            $rawText = $res['raw'];

            if (! is_array($parsed) || ! isset($parsed['sentiment_result'], $parsed['rehire_score'])) {
                return [
                    'success' => false,
                    'message' => "Respons {$res['provider_label']} tidak sesuai format JSON yang diharapkan.",
                    'evaluation' => null,
                ];
            }

            $sentiment = $this->normalizeSentiment($parsed['sentiment_result']);
            $complianceScore = round(min(100, max(0, (float) ($parsed['brief_compliance_score'] ?? 0))), 2);
            $rehireScore = round(min(100, max(0, (float) $parsed['rehire_score'])), 2);
            $details = is_array($parsed['brief_compliance_details'] ?? null)
                ? $parsed['brief_compliance_details']
                : [];
            $narrative = trim((string) ($parsed['rehire_narrative'] ?? ''));

            $evaluation = LlmEvaluation::updateOrCreate(
                ['content_id' => $content->id],
                [
                    'sentiment_result' => $sentiment,
                    'brief_compliance_score' => $complianceScore,
                    'brief_compliance_details' => $details,
                    'rehire_score' => $rehireScore,
                    'rehire_narrative' => $narrative !== '' ? $narrative : null,
                    'raw_llm_response' => $rawText,
                    'model_version' => $res['model'],
                ]
            );

            return [
                'success' => true,
                'message' => "Audit AI/LLM berhasil dieksekusi menggunakan {$res['provider_label']} ({$res['model']}).",
                'evaluation' => $evaluation,
            ];
        } catch (Throwable $e) {
            Log::error("LlmAuditService error for Content {$content->id}: {$e->getMessage()}");

            return [
                'success' => false,
                'message' => 'Gagal menghubungi AI Provider: ' . $e->getMessage(),
                'evaluation' => null,
            ];
        }
    }

    /**
     * Normalize sentiment distribution so the four buckets sum to 100.
     *
     * @param  array<string, mixed>  $raw
     * @return array{positive: int, neutral: int, negative: int, spam: int}
     */
    protected function normalizeSentiment(array $raw): array
    {
        $pos = max(0, (int) ($raw['positive'] ?? 0));
        $neu = max(0, (int) ($raw['neutral'] ?? 0));
        $neg = max(0, (int) ($raw['negative'] ?? 0));
        $spam = max(0, (int) ($raw['spam'] ?? 0));
        $sum = $pos + $neu + $neg + $spam;

        if ($sum <= 0) {
            return ['positive' => 0, 'neutral' => 100, 'negative' => 0, 'spam' => 0];
        }

        if ($sum === 100) {
            return ['positive' => $pos, 'neutral' => $neu, 'negative' => $neg, 'spam' => $spam];
        }

        $posScaled = (int) round(($pos / $sum) * 100);
        $neuScaled = (int) round(($neu / $sum) * 100);
        $negScaled = (int) round(($neg / $sum) * 100);
        $spamScaled = max(0, 100 - ($posScaled + $neuScaled + $negScaled));

        return [
            'positive' => $posScaled,
            'neutral' => $neuScaled,
            'negative' => $negScaled,
            'spam' => $spamScaled,
        ];
    }
}
