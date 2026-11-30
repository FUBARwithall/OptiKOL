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
        Schema::table('kol_socials', function (Blueprint $table) {
            if (! Schema::hasColumn('kol_socials', 'rate_card')) {
                $table->decimal('rate_card', 15, 2)->nullable()->after('follower_count');
            }
            if (! Schema::hasColumn('kol_socials', 'cpm_status')) {
                $table->string('cpm_status')->nullable()->after('median_cpm_calculated');
            }
        });

        Schema::table('kols', function (Blueprint $table) {
            if (! Schema::hasColumn('kols', 'real_name')) {
                $table->string('real_name')->nullable()->after('name');
            }
            if (! Schema::hasColumn('kols', 'persona')) {
                $table->string('persona')->nullable()->after('address');
            }
            if (! Schema::hasColumn('kols', 'torch_product_1')) {
                $table->string('torch_product_1')->nullable()->after('cpm_status');
            }
            if (! Schema::hasColumn('kols', 'torch_product_2')) {
                $table->string('torch_product_2')->nullable()->after('torch_product_1');
            }
            if (! Schema::hasColumn('kols', 'product_shipping_checklist')) {
                $table->boolean('product_shipping_checklist')->default(false)->after('torch_product_2');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kol_socials', function (Blueprint $table) {
            $table->dropColumn(['rate_card', 'cpm_status']);
        });

        Schema::table('kols', function (Blueprint $table) {
            $table->dropColumn([
                'real_name',
                'persona',
                'torch_product_1',
                'torch_product_2',
                'product_shipping_checklist',
            ]);
        });
    }
};
