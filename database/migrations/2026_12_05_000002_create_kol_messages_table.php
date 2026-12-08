<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kol_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kol_id')->constrained('kols')->cascadeOnDelete();
            $table->foreignUuid('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('campaign_kol_id')->nullable()->constrained('campaign_kol')->nullOnDelete();
            $table->string('message_type', 20)->default('text');
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['kol_id', 'created_at']);
            $table->index(['kol_id', 'read_at']);
            $table->index('campaign_kol_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kol_messages');
    }
};
