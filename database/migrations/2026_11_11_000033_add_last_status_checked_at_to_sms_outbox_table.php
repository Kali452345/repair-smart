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
        Schema::table('sms_outbox', function (Blueprint $table) {
            $table->timestamp('last_status_checked_at')->nullable()->after('delivered_at');
        });

        DB::statement(
            "CREATE INDEX sms_outbox_status_poll_idx
             ON sms_outbox (last_status_checked_at, id)
             WHERE state = 'accepted' AND provider_message_id IS NOT NULL",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS sms_outbox_status_poll_idx');

        Schema::table('sms_outbox', function (Blueprint $table) {
            $table->dropColumn('last_status_checked_at');
        });
    }
};
