<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kols', function (Blueprint $table) {
            if (! Schema::hasColumn('kols', 'aggregate_avg_views')) {
                $table->decimal('aggregate_avg_views', 15, 2)->default(0);
            }

            if (! Schema::hasColumn('kols', 'aggregate_engagement_rate')) {
                $table->decimal('aggregate_engagement_rate', 8, 4)->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('kols', function (Blueprint $table) {
            if (Schema::hasColumn('kols', 'aggregate_avg_views')) {
                $table->dropColumn('aggregate_avg_views');
            }

            if (Schema::hasColumn('kols', 'aggregate_engagement_rate')) {
                $table->dropColumn('aggregate_engagement_rate');
            }
        });
    }
};
