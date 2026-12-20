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
        Schema::table('community_posts', function (Blueprint $table) {
            $table->timestamp('moderated_at')->nullable()->index();
            $table->text('moderation_reason')->nullable();
            // Historical identity stays available even if the staff account is deleted.
            $table->unsignedBigInteger('moderated_by')->nullable();
            $table->string('moderator_name')->nullable();
            $table->string('moderated_owner_name')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('community_posts', function (Blueprint $table) {
            $table->dropIndex(['moderated_at']);
            $table->dropColumn(['moderated_at', 'moderation_reason', 'moderated_by', 'moderator_name', 'moderated_owner_name']);
        });
    }
};
