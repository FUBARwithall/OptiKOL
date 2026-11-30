<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_kol_id')->constrained('campaign_kol')->cascadeOnDelete();
            $table->foreignUuid('video_submission_id')->nullable()->constrained('video_submissions')->nullOnDelete();
            $table->string('platform'); // instagram, tiktok, youtube
            $table->string('content_url');
            $table->date('published_at'); // T0
            $table->date('scrape_due_at'); // T0 + 7 days
            $table->string('scrape_status')->default('pending'); // pending, scheduled, in_progress, completed, failed
            $table->string('apify_run_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('content_metrics', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('content_id')->constrained('contents')->cascadeOnDelete();
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('comments_count')->default(0);
            $table->unsignedBigInteger('shares')->default(0);
            $table->decimal('engagement_rate', 8, 4)->default(0);
            $table->jsonb('raw_apify_data')->nullable();
            $table->jsonb('comments_sample')->nullable();
            $table->timestamp('scraped_at')->nullable();
            $table->timestamps();
        });

        Schema::create('llm_evaluations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('content_id')->constrained('contents')->cascadeOnDelete();
            $table->jsonb('sentiment_result')->nullable(); // { positive: %, neutral: %, negative: %, spam: % }
            $table->decimal('brief_compliance_score', 5, 2)->default(0); // 0 - 100
            $table->jsonb('brief_compliance_details')->nullable(); // array of checkpoints
            $table->decimal('rehire_score', 5, 2)->default(0); // 0 - 100
            $table->text('rehire_narrative')->nullable();
            $table->longText('raw_llm_response')->nullable();
            $table->string('model_version')->default('gemini-2.0-flash');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('llm_evaluations');
        Schema::dropIfExists('content_metrics');
        Schema::dropIfExists('contents');
    }
};
