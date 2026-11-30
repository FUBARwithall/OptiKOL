<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kols', 'cpv_calculated')) {
            Schema::table('kols', function (Blueprint $table) {
                $table->decimal('cpv_calculated', 15, 4)->default(0);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('kols', 'cpv_calculated')) {
            Schema::table('kols', function (Blueprint $table) {
                $table->dropColumn('cpv_calculated');
            });
        }
    }
};
