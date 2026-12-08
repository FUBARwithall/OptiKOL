<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('avatar_path', 255)->nullable();
            $table->string('role')->default('kol_specialist');
            $table->string('approval_status', 20)->default('approved');
            $table->uuid('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();

            $table->index('approval_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('approved_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        Schema::create('kols', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('avatar_path', 255)->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('tier')->nullable();
            $table->unsignedBigInteger('follower_count')->default(0);
            $table->decimal('rate_card', 15, 2)->default(0);
            $table->decimal('cpm_calculated', 15, 2)->nullable();
            $table->string('cpm_status')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->decimal('aggregate_avg_views', 15, 2)->default(0);
            $table->decimal('aggregate_engagement_rate', 8, 4)->default(0);
            $table->decimal('cpv_calculated', 15, 4)->default(0);
            $table->string('real_name')->nullable();
            $table->string('persona')->nullable();
            $table->string('featured_product_1')->nullable();
            $table->string('featured_product_2')->nullable();
            $table->boolean('product_shipping_checklist')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('tier');
            $table->index('cpm_status');
            $table->index('is_active');
            $table->index('created_at');
        });

        Schema::create('kol_socials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->string('platform');
            $table->string('username')->nullable();
            $table->string('profile_url');
            $table->decimal('avg_views', 15, 2)->default(0);
            $table->decimal('median_views', 15, 2)->default(0);
            $table->jsonb('raw_video_data')->nullable();
            $table->timestamp('last_scraped_at')->nullable();
            $table->unsignedBigInteger('follower_count')->default(0);
            $table->string('tier')->nullable();
            $table->decimal('engagement_rate', 8, 4)->default(0);
            $table->decimal('cpm_calculated', 15, 2)->nullable();
            $table->decimal('median_cpm_calculated', 15, 2)->nullable();
            $table->decimal('rate_card', 15, 2)->nullable();
            $table->string('cpm_status')->nullable();
            $table->timestamps();

            $table->index('platform');
            $table->index('username');
        });

        Schema::create('kol_social_contents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_social_id')->constrained('kol_socials')->cascadeOnDelete();
            $table->unsignedSmallInteger('sample_rank');
            $table->string('external_id')->nullable();
            $table->text('content_url')->nullable();
            $table->string('content_type')->nullable();
            $table->text('title')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('comments_count')->default(0);
            $table->unsignedBigInteger('shares')->default(0);
            $table->decimal('engagement_rate', 8, 4)->default(0);
            $table->timestamp('scraped_at')->nullable();
            $table->jsonb('raw_data')->nullable();
            $table->timestamps();

            $table->unique(['kol_social_id', 'sample_rank']);
            $table->index(['kol_social_id', 'published_at']);
        });

        Schema::create('kol_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('personas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('sku')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('kol_persona', function (Blueprint $table) {
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->foreignUuid('persona_id')->constrained('personas')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['kol_id', 'persona_id']);
        });

        Schema::create('kol_product', function (Blueprint $table) {
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['kol_id', 'product_id']);
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('draft');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->decimal('budget', 15, 2)->default(0);
            $table->unsignedBigInteger('target_views')->nullable();
            $table->decimal('target_er', 5, 2)->nullable();
            $table->text('objective')->nullable();
            $table->text('sow')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('sow_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('campaign_products', function (Blueprint $table) {
            $table->foreignUuid('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['campaign_id', 'product_id']);
        });

        Schema::create('campaign_kol', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->string('deal_status')->default('prospecting');
            $table->decimal('agreed_rate', 15, 2)->nullable();
            $table->text('sow_content')->nullable();
            $table->timestamp('sow_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'kol_id']);
        });

        Schema::create('campaign_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_kol_id')->constrained('campaign_kol')->cascadeOnDelete();
            $table->unsignedInteger('task_number')->default(1);
            $table->string('title', 200);
            $table->string('platform', 30)->default('tiktok');
            $table->string('content_type', 50)->default('video_review');
            $table->string('creative_concept', 255)->nullable();
            $table->text('brief_notes')->nullable();
            $table->decimal('budget', 15, 2)->default(0);
            $table->date('due_date')->nullable();
            $table->string('status', 40)->default('pending_draft');
            $table->timestamps();

            $table->index(['campaign_kol_id', 'task_number']);
            $table->index(['due_date', 'status']);
        });

        Schema::create('video_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_kol_id')->constrained('campaign_kol')->cascadeOnDelete();
            $table->foreignUuid('campaign_task_id')->nullable()->constrained('campaign_tasks')->nullOnDelete();
            $table->foreignUuid('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->string('submission_type')->default('draft');
            $table->string('video_url')->nullable();
            $table->string('live_content_url')->nullable();
            $table->text('caption_draft')->nullable();
            $table->integer('version')->default(1);
            $table->string('status')->default('pending_review');
            $table->timestamps();

            $table->index(['campaign_task_id', 'version']);
        });

        Schema::create('video_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('video_submission_id')->constrained('video_submissions')->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('timestamp_marker')->nullable();
            $table->string('feedback_type')->default('general');
            $table->text('notes');
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
        });

        Schema::create('contents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_kol_id')->constrained('campaign_kol')->cascadeOnDelete();
            $table->foreignUuid('campaign_task_id')->nullable()->constrained('campaign_tasks')->nullOnDelete();
            $table->foreignUuid('video_submission_id')->nullable()->constrained('video_submissions')->nullOnDelete();
            $table->string('platform');
            $table->string('content_url');
            $table->date('published_at');
            $table->date('scrape_due_at');
            $table->string('scrape_status')->default('pending');
            $table->string('apify_run_id')->nullable()->index();
            $table->timestamps();

            $table->index('campaign_task_id');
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
            $table->jsonb('sentiment_result')->nullable();
            $table->decimal('brief_compliance_score', 5, 2)->default(0);
            $table->jsonb('brief_compliance_details')->nullable();
            $table->decimal('rehire_score', 5, 2)->default(0);
            $table->text('rehire_narrative')->nullable();
            $table->text('raw_llm_response')->nullable();
            $table->string('model_version')->default('gemini-2.0-flash');
            $table->timestamps();
        });

        Schema::create('scrape_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_social_id')->constrained('kol_socials')->cascadeOnDelete();
            $table->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('queued');
            $table->string('actor_id')->nullable();
            $table->string('apify_run_id')->nullable();
            $table->unsignedInteger('attempt')->default(0);
            $table->text('error')->nullable();
            $table->jsonb('metrics')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['kol_social_id', 'status']);
            $table->index('status');
            $table->index('requested_by');
        });

        DB::statement("
            CREATE UNIQUE INDEX scrape_runs_active_unique
            ON scrape_runs (kol_social_id)
            WHERE status IN ('queued', 'running')
        ");

        Schema::create('app_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(true);
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('scrape_runs');
        Schema::dropIfExists('llm_evaluations');
        Schema::dropIfExists('content_metrics');
        Schema::dropIfExists('contents');
        Schema::dropIfExists('video_reviews');
        Schema::dropIfExists('video_submissions');
        Schema::dropIfExists('campaign_tasks');
        Schema::dropIfExists('campaign_kol');
        Schema::dropIfExists('campaign_products');
        Schema::dropIfExists('sow_templates');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('kol_product');
        Schema::dropIfExists('kol_persona');
        Schema::dropIfExists('products');
        Schema::dropIfExists('personas');
        Schema::dropIfExists('kol_notes');
        Schema::dropIfExists('kol_social_contents');
        Schema::dropIfExists('kol_socials');
        Schema::dropIfExists('kols');
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
