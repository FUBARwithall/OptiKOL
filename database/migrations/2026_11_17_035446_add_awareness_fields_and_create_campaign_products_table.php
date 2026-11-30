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
        Schema::table('campaigns', function (Blueprint $table) {
            if (!Schema::hasColumn('campaigns', 'budget')) {
                $table->decimal('budget', 15, 2)->default(0);
            }
            if (!Schema::hasColumn('campaigns', 'target_views')) {
                $table->unsignedBigInteger('target_views')->nullable();
            }
            if (!Schema::hasColumn('campaigns', 'target_er')) {
                $table->decimal('target_er', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('campaigns', 'objective')) {
                $table->text('objective')->nullable();
            }
            if (!Schema::hasColumn('campaigns', 'sow')) {
                $table->text('sow')->nullable();
            }
        });

        if (!Schema::hasTable('campaign_products')) {
            Schema::create('campaign_products', function (Blueprint $table) {
                $table->foreignUuid('campaign_id')->constrained('campaigns')->cascadeOnDelete();
                $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
                $table->timestamps();

                $table->primary(['campaign_id', 'product_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_products');

        Schema::table('campaigns', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach (['budget', 'target_views', 'target_er', 'objective', 'sow'] as $column) {
                if (Schema::hasColumn('campaigns', $column)) {
                    $columnsToDrop[] = $column;
                }
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
