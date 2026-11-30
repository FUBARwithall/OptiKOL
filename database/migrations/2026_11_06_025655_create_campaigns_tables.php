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
        Schema::create('campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('draft'); // draft, active, completed, archived
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });

        Schema::create('sow_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('campaign_kol', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->string('deal_status')->default('prospecting'); // prospecting, contacted, negotiating, confirmed, rejected
            $table->decimal('agreed_rate', 15, 2)->nullable();
            $table->text('sow_content')->nullable();
            $table->timestamp('sow_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'kol_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campaign_kol');
        Schema::dropIfExists('sow_templates');
        Schema::dropIfExists('campaigns');
    }
};
