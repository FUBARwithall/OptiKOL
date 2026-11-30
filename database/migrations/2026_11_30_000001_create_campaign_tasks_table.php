<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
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

        Schema::table('video_submissions', function (Blueprint $table) {
            $table->foreignUuid('campaign_task_id')
                ->nullable()
                ->after('campaign_kol_id')
                ->constrained('campaign_tasks')
                ->nullOnDelete();

            $table->index(['campaign_task_id', 'version']);
        });

        Schema::table('contents', function (Blueprint $table) {
            $table->foreignUuid('campaign_task_id')
                ->nullable()
                ->after('campaign_kol_id')
                ->constrained('campaign_tasks')
                ->nullOnDelete();

            $table->index('campaign_task_id');
        });

        $this->backfillExistingDeals();
    }

    /**
     * Backfill a default VT #1 task for existing campaign_kol deals that already have
     * submissions, contents, or are in active production stages.
     */
    protected function backfillExistingDeals(): void
    {
        $deals = DB::table('campaign_kol')->get();
        $now = now();

        foreach ($deals as $deal) {
            $hasSubmissions = DB::table('video_submissions')->where('campaign_kol_id', $deal->id)->exists();
            $hasContents = DB::table('contents')->where('campaign_kol_id', $deal->id)->exists();
            $isActiveProduction = in_array($deal->deal_status, ['deal_agreed', 'confirmed', 'product_sent', 'awaiting_draft'], true);

            if (! $hasSubmissions && ! $hasContents && ! $isActiveProduction) {
                continue;
            }

            $platform = DB::table('contents')
                ->where('campaign_kol_id', $deal->id)
                ->value('platform')
                ?? DB::table('kol_socials')->where('kol_id', $deal->kol_id)->value('platform')
                ?? 'tiktok';

            $latestSubmissionStatus = DB::table('video_submissions')
                ->where('campaign_kol_id', $deal->id)
                ->orderByDesc('version')
                ->value('status');

            $taskStatus = match (true) {
                $hasContents || $latestSubmissionStatus === 'published' => 'published',
                $latestSubmissionStatus === 'approved' => 'approved',
                $latestSubmissionStatus === 'revision_requested' => 'revision_requested',
                $latestSubmissionStatus === 'pending_review' => 'in_review',
                default => 'pending_draft',
            };

            $taskId = (string) Str::uuid();

            DB::table('campaign_tasks')->insert([
                'id' => $taskId,
                'campaign_kol_id' => $deal->id,
                'task_number' => 1,
                'title' => 'VT #1 - Konten Utama',
                'platform' => $platform,
                'content_type' => 'video_review',
                'creative_concept' => null,
                'brief_notes' => $deal->sow_content,
                'budget' => (float) ($deal->agreed_rate ?? 0),
                'due_date' => null,
                'status' => $taskStatus,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($hasSubmissions) {
                DB::table('video_submissions')
                    ->where('campaign_kol_id', $deal->id)
                    ->whereNull('campaign_task_id')
                    ->update(['campaign_task_id' => $taskId]);
            }

            if ($hasContents) {
                DB::table('contents')
                    ->where('campaign_kol_id', $deal->id)
                    ->whereNull('campaign_task_id')
                    ->update(['campaign_task_id' => $taskId]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campaign_task_id');
        });

        Schema::table('video_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('campaign_task_id');
        });

        Schema::dropIfExists('campaign_tasks');
    }
};
