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
        Schema::create('video_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_kol_id')->constrained('campaign_kol')->cascadeOnDelete();
            $table->foreignUuid('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->string('submission_type')->default('draft'); // draft, published
            $table->string('video_url')->nullable(); // Google Drive, Loom, or direct file link for draft
            $table->string('live_content_url')->nullable(); // Instagram/TikTok/YouTube link once published
            $table->text('caption_draft')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('status')->default('pending_review'); // pending_review, revision_requested, approved, published
            $table->timestamps();
        });

        Schema::create('video_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('video_submission_id')->constrained('video_submissions')->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('timestamp_marker')->nullable(); // e.g. "00:45", "01:20"
            $table->string('feedback_type')->default('general'); // general, fix, retake, visual, audio, compliance
            $table->text('notes');
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_reviews');
        Schema::dropIfExists('video_submissions');
    }
};
