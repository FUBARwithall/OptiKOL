<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index the columns used by the KOL directory filters and default sort.
     */
    public function up(): void
    {
        Schema::table('kols', function (Blueprint $table) {
            $table->index('tier');
            $table->index('cpm_status');
            $table->index('is_active');
            $table->index('created_at');
        });

        Schema::table('kol_socials', function (Blueprint $table) {
            $table->index('platform');
            $table->index('username');
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('kol_socials', function (Blueprint $table) {
            $table->dropIndex(['username']);
            $table->dropIndex(['platform']);
        });

        Schema::table('kols', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['is_active']);
            $table->dropIndex(['cpm_status']);
            $table->dropIndex(['tier']);
        });
    }
};
