<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('kol_socials', 'follower_count')) {
            Schema::table('kol_socials', function (Blueprint $table) {
                $table->unsignedBigInteger('follower_count')->default(0);
            });
        }

        if (!Schema::hasColumn('kol_socials', 'tier')) {
            Schema::table('kol_socials', function (Blueprint $table) {
                $table->string('tier')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('kol_socials', function (Blueprint $table) {
            $table->dropColumn(['follower_count', 'tier']);
        });
    }
};
