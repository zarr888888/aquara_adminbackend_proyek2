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
        Schema::table('lapor_darurats', function (Blueprint $table) {
            $table->string('judul', 150)->nullable();
            $table->string('lokasi_manual', 500)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('photo_asset_id')->nullable();
            $table->string('photo_asset_format', 4)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lapor_darurats', function (Blueprint $table) {
            $table->dropColumn(['judul', 'lokasi_manual', 'latitude', 'longitude', 'photo_asset_id', 'photo_asset_format']);
        });
    }
};
