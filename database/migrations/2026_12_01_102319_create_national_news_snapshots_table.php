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
        Schema::create('national_news_snapshots', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('items')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->boolean('last_attempt_failed')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('national_news_snapshots');
    }
};
