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
        Schema::create('kols', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('tier')->nullable(); // nano, micro_b, micro_a, middle_b, middle_a, macro
            $table->unsignedBigInteger('follower_count')->default(0);
            $table->decimal('rate_card', 15, 2)->default(0);
            $table->decimal('cpm_calculated', 15, 2)->nullable();
            $table->string('cpm_status')->nullable(); // worth_it, bagus, ok, perlu_diperbaiki, gagal
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('kol_socials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->string('platform'); // instagram, tiktok, youtube
            $table->string('username')->nullable();
            $table->string('profile_url');
            $table->decimal('avg_views', 15, 2)->default(0);
            $table->decimal('median_views', 15, 2)->default(0);
            $table->jsonb('raw_video_data')->nullable(); // last 10 video view counts
            $table->timestamp('last_scraped_at')->nullable();
            $table->timestamps();
        });

        Schema::create('kol_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('note');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kol_notes');
        Schema::dropIfExists('kol_socials');
        Schema::dropIfExists('kols');
    }
};
