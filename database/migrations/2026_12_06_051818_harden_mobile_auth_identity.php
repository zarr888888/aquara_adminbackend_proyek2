<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Do not infer recovery ownership from the legacy activation flag.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('otp_email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->unique('google_id');
        });
        // Old challenges do not carry the hardened issuance guarantees.
        DB::table('otp_challenges')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['otp_email_verified_at', 'phone_verified_at']);
        });
    }
};
