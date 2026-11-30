<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Content;
use App\Models\ContentMetric;
use App\Models\Kol;
use App\Models\LlmEvaluation;
use App\Models\Product;
use App\Models\User;
use App\Models\VideoReview;
use App\Models\VideoSubmission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MockCampaignSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::where('role', 'kol_specialist')->first()
            ?? User::where('role', 'admin')->first()
            ?? User::first();

        if (! $creator) {
            $this->command?->warn('Tidak ada user ditemukan. Lewati MockCampaignSeeder.');
            return;
        }

        $kols = Kol::with('socials')->get()->keyBy('name');
        $products = Product::all()->keyBy('name');

        if ($kols->isEmpty()) {
            $this->command?->warn('Tidak ada data KOL ditemukan. Lewati MockCampaignSeeder.');
            return;
        }

        DB::transaction(function () use ($creator, $kols, $products) {
            // =========================================================================
            // 1. COMPLETED CAMPAIGN (Full workflow: Deals -> Published -> H+7 -> LLM)
            // =========================================================================
            $camp1 = Campaign::updateOrCreate(
                ['name' => 'Torch Back-to-Campus & Commuter 2026'],
                [
                    'created_by' => $creator->id,
                    'description' => 'Kampanye awareness backpack harian dan komuter untuk mahasiswa dan pekerja muda.',
                    'status' => 'completed',
                    'budget' => 15000000,
                    'target_views' => 500000,
                    'target_er' => 4.50,
                    'objective' => 'Meningkatkan awareness lini backpack komuter Torch (Metro Ride 20L & Gaesa) dengan highlight kompartemen laptop 15 inci dan bahan water-resistant.',
                    'sow' => "1. Buat 1 video Reels/TikTok berdurasi 45-60 detik.\n2. Tunjukkan kapasitas tas saat membawa laptop, tumbler, dan perlengkapan harian.\n3. Wajib mencantumkan hashtag #TorchCommuter #TemanPerjalanan dan tag @torch.id.\n4. Cantumkan link keranjang kuning / bio.",
                    'start_date' => now()->subDays(45)->toDateString(),
                    'end_date' => now()->subDays(15)->toDateString(),
                ]
            );

            $camp1ProductIds = collect(['Metro Ride 20L', 'Gaesa'])
                ->map(fn ($name) => $products->get($name)?->id)
                ->filter()
                ->values()
                ->all();
            if (! empty($camp1ProductIds)) {
                $camp1->products()->syncWithoutDetaching($camp1ProductIds);
            }

            $completedEntries = [
                [
                    'kol' => 'Feri Murdiyanto',
                    'rate' => 1800000,
                    'platform' => 'tiktok',
                    'url' => 'https://www.tiktok.com/@ferimurdiyanto/video/74011223344',
                    'views' => 142500,
                    'likes' => 8420,
                    'comments' => 315,
                    'shares' => 290,
                    'er' => 6.33,
                    'compliance' => 92,
                    'rehire' => 91,
                    'sentiment' => ['positive' => 78, 'neutral' => 18, 'negative' => 3, 'spam' => 1],
                    'narrative' => 'Penyampaian fitur water-resistant Metro Ride 20L sangat natural dan relevan dengan audiens komuter. Engagement tinggi dengan banyak pertanyaan soal varian warna.',
                    'had_revision' => true,
                ],
                [
                    'kol' => 'Kita Cobain',
                    'rate' => 1500000,
                    'platform' => 'tiktok',
                    'url' => 'https://www.tiktok.com/@kitacobain/video/74022334455',
                    'views' => 96400,
                    'likes' => 5110,
                    'comments' => 210,
                    'shares' => 145,
                    'er' => 5.67,
                    'compliance' => 88,
                    'rehire' => 86,
                    'sentiment' => ['positive' => 74, 'neutral' => 21, 'negative' => 4, 'spam' => 1],
                    'narrative' => 'Format review jujur memicu diskusi aktif di kolom komentar. CPM sangat efisien di bawah benchmark Torch.',
                    'had_revision' => false,
                ],
                [
                    'kol' => 'Leonard Adrian',
                    'rate' => 1250000,
                    'platform' => 'instagram',
                    'url' => 'https://www.instagram.com/reel/C9TorchCommuter01/',
                    'views' => 54800,
                    'likes' => 2950,
                    'comments' => 120,
                    'shares' => 85,
                    'er' => 5.76,
                    'compliance' => 84,
                    'rehire' => 82,
                    'sentiment' => ['positive' => 71, 'neutral' => 24, 'negative' => 4, 'spam' => 1],
                    'narrative' => 'Visual sinematik cocok untuk positioning lifestyle Gaesa. Disarankan memperjelas call-to-action di akhir video pada kolaborasi berikutnya.',
                    'had_revision' => false,
                ],
                [
                    'kol' => 'amnadia_',
                    'rate' => 1200000,
                    'platform' => 'tiktok',
                    'url' => 'https://www.tiktok.com/@amnadia/video/74033445566',
                    'views' => 78900,
                    'likes' => 4120,
                    'comments' => 175,
                    'shares' => 110,
                    'er' => 5.58,
                    'compliance' => 90,
                    'rehire' => 89,
                    'sentiment' => ['positive' => 80, 'neutral' => 17, 'negative' => 2, 'spam' => 1],
                    'narrative' => 'Hook 3 detik pertama kuat dan storytelling What-In-My-Bag sesuai brief SoW. Direkomendasikan untuk rehire.',
                    'had_revision' => false,
                ],
            ];

            foreach ($completedEntries as $idx => $entry) {
                $kol = $kols->get($entry['kol']);
                if (! $kol) {
                    continue;
                }

                $deal = CampaignKol::firstOrCreate(
                    ['campaign_id' => $camp1->id, 'kol_id' => $kol->id],
                    [
                        'deal_status' => 'awaiting_draft',
                        'agreed_rate' => $entry['rate'],
                        'sow_content' => $camp1->sow,
                        'sow_sent_at' => now()->subDays(40),
                    ]
                );

                if ($deal->submissions()->exists()) {
                    continue;
                }

                $submittedBy = $kol->user_id ?? $creator->id;

                if ($entry['had_revision']) {
                    $v1 = VideoSubmission::create([
                        'campaign_kol_id' => $deal->id,
                        'submitted_by' => $submittedBy,
                        'submission_type' => 'draft',
                        'video_url' => 'https://drive.google.com/file/d/mock-commuter-v1',
                        'caption_draft' => 'Draft awal review tas komuter Torch Metro Ride 20L.',
                        'version' => 1,
                        'status' => 'revision_requested',
                    ]);

                    VideoReview::create([
                        'video_submission_id' => $v1->id,
                        'reviewer_id' => $creator->id,
                        'timestamp_marker' => '00:14',
                        'feedback_type' => 'visual',
                        'notes' => 'Mohon perlihatkan lebih dekat resleting anti air dan slot laptop 15 inci.',
                        'is_resolved' => true,
                    ]);
                }

                $publishedSub = VideoSubmission::create([
                    'campaign_kol_id' => $deal->id,
                    'submitted_by' => $submittedBy,
                    'submission_type' => 'published',
                    'video_url' => 'https://drive.google.com/file/d/mock-commuter-final-' . ($idx + 1),
                    'live_content_url' => $entry['url'],
                    'caption_draft' => 'Tas andalan buat ngampus dan kerja anti kehujanan! #TorchCommuter #TemanPerjalanan',
                    'version' => $entry['had_revision'] ? 2 : 1,
                    'status' => 'published',
                ]);

                $publishedAt = now()->subDays(22 + $idx);
                $content = Content::create([
                    'campaign_kol_id' => $deal->id,
                    'video_submission_id' => $publishedSub->id,
                    'platform' => $entry['platform'],
                    'content_url' => $entry['url'],
                    'published_at' => $publishedAt->toDateString(),
                    'scrape_due_at' => $publishedAt->copy()->addDays(7)->toDateString(),
                    'scrape_status' => 'completed',
                ]);

                ContentMetric::create([
                    'content_id' => $content->id,
                    'views' => $entry['views'],
                    'likes' => $entry['likes'],
                    'comments_count' => $entry['comments'],
                    'shares' => $entry['shares'],
                    'engagement_rate' => $entry['er'],
                    'comments_sample' => [
                        'Ini muat laptop 15 inch ga kak?',
                        'Udah pake Torch 2 tahun masih awet banget!',
                        'Warnanya cakep, link di keranjang kuning ya?',
                    ],
                    'scraped_at' => $publishedAt->copy()->addDays(7),
                ]);

                LlmEvaluation::create([
                    'content_id' => $content->id,
                    'sentiment_result' => $entry['sentiment'],
                    'brief_compliance_score' => $entry['compliance'],
                    'brief_compliance_details' => [
                        ['checkpoint' => 'Durasi 45-60 detik', 'passed' => true],
                        ['checkpoint' => 'Demo kompartemen laptop & water-resistant', 'passed' => true],
                        ['checkpoint' => 'Hashtag #TorchCommuter & tag @torch.id', 'passed' => true],
                    ],
                    'rehire_score' => $entry['rehire'],
                    'rehire_narrative' => $entry['narrative'],
                    'model_version' => 'gemini-2.0-flash',
                ]);
            }

            // =========================================================================
            // 2. ACTIVE CAMPAIGN (All pipeline stages + Portal states)
            // =========================================================================
            $camp2 = Campaign::updateOrCreate(
                ['name' => 'Torch Kanzaki Holiday Travel Series'],
                [
                    'created_by' => $creator->id,
                    'description' => 'Kampanye travel gear liburan akhir tahun fokus Kanzaki 30L cabin backpack & waistbag Takahiro.',
                    'status' => 'active',
                    'budget' => 25000000,
                    'target_views' => 750000,
                    'target_er' => 4.00,
                    'objective' => 'Mendorong konversi penjualan tas travel cabin-size Kanzaki 30L dan waistbag Takahiro menjelang musim liburan.',
                    'sow' => "1. Tunjukkan packing checklist 3 hari 2 malam menggunakan Kanzaki 30L.\n2. Highlight bukaan koper 180 derajat dan kombinasi dengan waistbag Takahiro untuk dokumen perjalanan.\n3. Sertakan kode promo khusus kreator di caption.",
                    'start_date' => now()->subDays(10)->toDateString(),
                    'end_date' => now()->addDays(20)->toDateString(),
                ]
            );

            $camp2ProductIds = collect(['Kanzaki 30L', 'Takahiro'])
                ->map(fn ($name) => $products->get($name)?->id)
                ->filter()
                ->values()
                ->all();
            if (! empty($camp2ProductIds)) {
                $camp2->products()->syncWithoutDetaching($camp2ProductIds);
            }

            // 2a. Approved draft (siap Lapor Link Tayang di KOL Portal)
            if ($kol = $kols->get('Den Dimas (Bubur Ayam Racer)')) {
                $deal = CampaignKol::firstOrCreate(
                    ['campaign_id' => $camp2->id, 'kol_id' => $kol->id],
                    [
                        'deal_status' => 'awaiting_draft',
                        'agreed_rate' => 15000000,
                        'sow_content' => $camp2->sow,
                        'sow_sent_at' => now()->subDays(7),
                    ]
                );
                if (! $deal->submissions()->exists()) {
                    VideoSubmission::create([
                        'campaign_kol_id' => $deal->id,
                        'submitted_by' => $kol->user_id ?? $creator->id,
                        'submission_type' => 'draft',
                        'video_url' => 'https://drive.google.com/file/d/mock-kanzaki-dendimas-approved',
                        'caption_draft' => 'Packing 3 hari tanpa bagasi tercatat cukup pakai Torch Kanzaki 30L!',
                        'version' => 1,
                        'status' => 'approved',
                    ]);
                }
            }

            // 2b. Revision requested with unresolved notes
            if ($kol = $kols->get('Ade Ferdinand')) {
                $deal = CampaignKol::firstOrCreate(
                    ['campaign_id' => $camp2->id, 'kol_id' => $kol->id],
                    [
                        'deal_status' => 'awaiting_draft',
                        'agreed_rate' => 750000,
                        'sow_content' => $camp2->sow,
                        'sow_sent_at' => now()->subDays(6),
                    ]
                );
                if (! $deal->submissions()->exists()) {
                    $sub = VideoSubmission::create([
                        'campaign_kol_id' => $deal->id,
                        'submitted_by' => $kol->user_id ?? $creator->id,
                        'submission_type' => 'draft',
                        'video_url' => 'https://drive.google.com/file/d/mock-kanzaki-ade-v1',
                        'caption_draft' => 'Roadtrip weekend bawa Kanzaki 30L & Takahiro.',
                        'version' => 1,
                        'status' => 'revision_requested',
                    ]);
                    VideoReview::create([
                        'video_submission_id' => $sub->id,
                        'reviewer_id' => $creator->id,
                        'timestamp_marker' => '00:08',
                        'feedback_type' => 'visual',
                        'notes' => 'Logo Torch di bagian depan tas agak blur, mohon ambil ulang shot close-up 2 detik.',
                        'is_resolved' => false,
                    ]);
                    VideoReview::create([
                        'video_submission_id' => $sub->id,
                        'reviewer_id' => $creator->id,
                        'timestamp_marker' => '00:24',
                        'feedback_type' => 'compliance',
                        'notes' => 'Tambahkan teks overlay ukuran 30L Cabin Friendly sesuai brief SoW.',
                        'is_resolved' => false,
                    ]);
                }
            }

            // 2c. Pending review (antrean Review Drafts PIC)
            if ($kol = $kols->get('itssunnyjpeg')) {
                $deal = CampaignKol::firstOrCreate(
                    ['campaign_id' => $camp2->id, 'kol_id' => $kol->id],
                    [
                        'deal_status' => 'awaiting_draft',
                        'agreed_rate' => 800000,
                        'sow_content' => $camp2->sow,
                        'sow_sent_at' => now()->subDays(5),
                    ]
                );
                if (! $deal->submissions()->exists()) {
                    VideoSubmission::create([
                        'campaign_kol_id' => $deal->id,
                        'submitted_by' => $kol->user_id ?? $creator->id,
                        'submission_type' => 'draft',
                        'video_url' => 'https://drive.google.com/file/d/mock-kanzaki-sunny-v1',
                        'caption_draft' => 'Travel outfit + Kanzaki 30L yang super praktis buat bandara.',
                        'version' => 1,
                        'status' => 'pending_review',
                    ]);
                }
            }

            // 2d. Published awaiting H+7 scrape
            if ($kol = $kols->get('Kita Cobain')) {
                $deal = CampaignKol::firstOrCreate(
                    ['campaign_id' => $camp2->id, 'kol_id' => $kol->id],
                    [
                        'deal_status' => 'awaiting_draft',
                        'agreed_rate' => 1500000,
                        'sow_content' => $camp2->sow,
                        'sow_sent_at' => now()->subDays(9),
                    ]
                );
                if (! $deal->submissions()->exists()) {
                    $pubSub = VideoSubmission::create([
                        'campaign_kol_id' => $deal->id,
                        'submitted_by' => $kol->user_id ?? $creator->id,
                        'submission_type' => 'published',
                        'video_url' => 'https://drive.google.com/file/d/mock-kanzaki-kitacobain-final',
                        'live_content_url' => 'https://www.tiktok.com/@kitacobain/video/74099887766',
                        'caption_draft' => 'Muat baju 4 hari tanpa koper! Cek Kanzaki 30L di keranjang kuning.',
                        'version' => 1,
                        'status' => 'published',
                    ]);
                    $pubAt = now()->subDays(2);
                    Content::create([
                        'campaign_kol_id' => $deal->id,
                        'video_submission_id' => $pubSub->id,
                        'platform' => 'tiktok',
                        'content_url' => 'https://www.tiktok.com/@kitacobain/video/74099887766',
                        'published_at' => $pubAt->toDateString(),
                        'scrape_due_at' => $pubAt->copy()->addDays(7)->toDateString(),
                        'scrape_status' => 'pending',
                    ]);
                }
            }

            // 2e. Awaiting first draft (0 submissions) + earlier pipeline stages
            $pipelineExtras = [
                ['name' => 'Tirza Christina', 'status' => 'awaiting_draft', 'rate' => 350000],
                ['name' => 'jar.exz', 'status' => 'product_sent', 'rate' => 1500000],
                ['name' => 'babyviooo__', 'status' => 'negotiating', 'rate' => 500000],
                ['name' => 'aan ilyas', 'status' => 'contacted', 'rate' => 5500000],
            ];
            foreach ($pipelineExtras as $extra) {
                $kol = $kols->get($extra['name']);
                if (! $kol) {
                    continue;
                }
                CampaignKol::firstOrCreate(
                    ['campaign_id' => $camp2->id, 'kol_id' => $kol->id],
                    [
                        'deal_status' => $extra['status'],
                        'agreed_rate' => $extra['rate'],
                        'sow_content' => $camp2->sow,
                        'sow_sent_at' => in_array($extra['status'], ['awaiting_draft', 'product_sent']) ? now()->subDays(3) : null,
                    ]
                );
            }

            // =========================================================================
            // 3. ACTIVE PROMO CAMPAIGN (Budget tersisa banyak untuk demo SPK)
            // =========================================================================
            $camp3 = Campaign::updateOrCreate(
                ['name' => 'Torch Gifting & Everyday Carry Promo'],
                [
                    'created_by' => $creator->id,
                    'description' => 'Kampanye bundling kado fungsional dan tas harian compact.',
                    'status' => 'active',
                    'budget' => 12000000,
                    'target_views' => 300000,
                    'target_er' => 3.80,
                    'objective' => 'Meningkatkan penjualan paket Gifting for Suami (Bundle), Aichi waistbag, dan Shikoku 22L.',
                    'sow' => "1. Angkat storytelling ide kado praktis untuk pasangan atau aktivitas harian.\n2. Tampilkan unboxing box bundle & detail kompartemen Aichi / Shikoku 22L.",
                    'start_date' => now()->subDays(2)->toDateString(),
                    'end_date' => now()->addDays(28)->toDateString(),
                ]
            );

            $camp3ProductIds = collect(['Gifting for Suami (Bundle)', 'Aichi', 'Shikoku 22L'])
                ->map(fn ($name) => $products->get($name)?->id)
                ->filter()
                ->values()
                ->all();
            if (! empty($camp3ProductIds)) {
                $camp3->products()->syncWithoutDetaching($camp3ProductIds);
            }

            foreach ([
                ['name' => 'ridewithyou_', 'status' => 'deal_agreed', 'rate' => 250000],
                ['name' => 'moresundayplease', 'status' => 'contacted', 'rate' => 150000],
            ] as $item) {
                $kol = $kols->get($item['name']);
                if (! $kol) {
                    continue;
                }
                CampaignKol::firstOrCreate(
                    ['campaign_id' => $camp3->id, 'kol_id' => $kol->id],
                    [
                        'deal_status' => $item['status'],
                        'agreed_rate' => $item['rate'],
                        'sow_content' => $camp3->sow,
                    ]
                );
            }

            // =========================================================================
            // 4. DRAFT CAMPAIGN (Kosong, siap untuk demo SPK Rekomendasi dari nol)
            // =========================================================================
            $camp4 = Campaign::updateOrCreate(
                ['name' => 'Torch Urban Cyclist & Outdoor Q4'],
                [
                    'created_by' => $creator->id,
                    'description' => 'Kampanye Q4 untuk segmen pesepeda urban dan aktivitas outdoor ringan.',
                    'status' => 'draft',
                    'budget' => 18000000,
                    'target_views' => 600000,
                    'target_er' => 4.20,
                    'objective' => 'Menjangkau audiens outdoor & urban cyclist menggunakan waistbag Hamura dan backpack Shikoku 22L.',
                    'sow' => "1. Konten POV riding / aktivitas outdoor dengan Hamura & Shikoku 22L.\n2. Fokus kenyamanan strap dan akses cepat saat bergerak.",
                    'start_date' => now()->addDays(7)->toDateString(),
                    'end_date' => now()->addDays(37)->toDateString(),
                ]
            );

            $camp4ProductIds = collect(['Hamura', 'Shikoku 22L'])
                ->map(fn ($name) => $products->get($name)?->id)
                ->filter()
                ->values()
                ->all();
            if (! empty($camp4ProductIds)) {
                $camp4->products()->syncWithoutDetaching($camp4ProductIds);
            }
        });
    }
}
