<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrape_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_social_id')->constrained('kol_socials')->cascadeOnDelete();
            $table->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('queued'); // queued, running, succeeded, failed, aborted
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

        // Only one active scrape per social account. Postgres and SQLite both
        // support partial indexes, so the database enforces this even if two
        // requests arrive at the same time.
        DB::statement("
            CREATE UNIQUE INDEX scrape_runs_active_unique
            ON scrape_runs (kol_social_id)
            WHERE status IN ('queued', 'running')
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('scrape_runs');
    }
};
