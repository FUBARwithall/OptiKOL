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
        Schema::create('personas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('sku')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('kol_persona', function (Blueprint $table) {
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->foreignUuid('persona_id')->constrained('personas')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['kol_id', 'persona_id']);
        });

        Schema::create('kol_product', function (Blueprint $table) {
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['kol_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kol_product');
        Schema::dropIfExists('kol_persona');
        Schema::dropIfExists('products');
        Schema::dropIfExists('personas');
    }
};
