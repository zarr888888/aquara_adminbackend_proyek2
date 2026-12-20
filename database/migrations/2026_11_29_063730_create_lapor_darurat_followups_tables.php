<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapor_darurat_status_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapor_darurat_id')->constrained()->cascadeOnDelete();
            $table->foreignId('officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_laporan');
            $table->text('catatan')->nullable();
            $table->string('evidence_id')->nullable();
            $table->string('evidence_format', 4)->nullable();
            $table->timestamp('changed_at');
            $table->index(['lapor_darurat_id', 'id']);
        });

        Schema::create('lapor_darurat_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lapor_darurat_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('komentar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapor_darurat_reviews');
        Schema::dropIfExists('lapor_darurat_status_events');
    }
};
