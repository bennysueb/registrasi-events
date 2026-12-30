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
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('send_feedback_on_checkin')->default(false)->after('is_feedback_active');
            $table->boolean('show_feedback_popup_on_success')->default(false)->after('send_feedback_on_checkin');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['send_feedback_on_checkin', 'show_feedback_popup_on_success']);
        });
    }
};
