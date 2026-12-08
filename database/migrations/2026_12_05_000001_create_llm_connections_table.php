<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('llm_connections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider', 50)->unique();
            $table->text('api_key')->nullable();
            $table->string('selected_model', 150)->nullable();
            $table->json('available_models')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('last_pinged_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llm_connections');
    }
};
