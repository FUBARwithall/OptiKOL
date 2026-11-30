<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kol_socials', 'cpm_calculated')) {
            Schema::table('kol_socials', function (Blueprint $table) {
                $table->decimal('cpm_calculated', 15, 2)->nullable();
                $table->decimal('median_cpm_calculated', 15, 2)->nullable();
            });
        }

        if (! Schema::hasTable('kol_social_contents')) {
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
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kol_social_contents');

        if (Schema::hasColumn('kol_socials', 'cpm_calculated')) {
            Schema::table('kol_socials', function (Blueprint $table) {
                $table->dropColumn(['cpm_calculated', 'median_cpm_calculated']);
            });
        }
    }
};
