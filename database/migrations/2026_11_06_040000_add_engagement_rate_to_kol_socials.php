<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kol_socials', 'engagement_rate')) {
            Schema::table('kol_socials', function (Blueprint $table) {
                $table->decimal('engagement_rate', 8, 4)->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kol_socials', 'engagement_rate')) {
            Schema::table('kol_socials', function (Blueprint $table) {
                $table->dropColumn('engagement_rate');
            });
        }
    }
};
