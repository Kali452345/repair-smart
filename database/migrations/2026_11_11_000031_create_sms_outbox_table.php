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
        Schema::create('sms_outbox', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('branch_id');
            $table->uuid('repair_id');
            $table->uuid('repair_status_event_id')->nullable();
            $table->string('event_key', 80);
            $table->string('event_type', 40);
            $table->string('state', 20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('send_lease_expires_at')->nullable();
            $table->uuid('send_lease_owner')->nullable();
            $table->text('recipient')->nullable();
            $table->text('payload')->nullable();
            $table->string('provider_message_id', 120)->nullable();
            $table->string('last_error_code', 60)->nullable();
            $table->string('last_error_message', 500)->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('suppressed_at')->nullable();
            $table->string('suppression_reason', 80)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'repair_id', 'event_key']);
            $table->index(['shop_id', 'state', 'next_attempt_at']);
            $table->index(['shop_id', 'repair_id']);
            $table->index('provider_message_id');

            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'repair_id'])
                ->references(['shop_id', 'id'])
                ->on('repairs')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'repair_status_event_id'])
                ->references(['shop_id', 'id'])
                ->on('repair_status_events')
                ->restrictOnDelete();
        });

        $states = "'pending','sending','accepted','delivered','retry_wait','failed','ambiguous','suppressed'";

        DB::statement("ALTER TABLE sms_outbox ADD CONSTRAINT sms_outbox_state_check CHECK (state IN ({$states}))");
        DB::statement('ALTER TABLE sms_outbox ADD CONSTRAINT sms_outbox_attempts_check CHECK (attempts >= 0)');
        DB::statement(
            "ALTER TABLE sms_outbox ADD CONSTRAINT sms_outbox_recipient_check
             CHECK (recipient IS NULL OR recipient <> '')",
        );

        DB::statement(
            "CREATE INDEX sms_outbox_due_dispatch_idx
             ON sms_outbox (next_attempt_at, id)
             WHERE state IN ('pending','retry_wait')",
        );
        DB::statement(
            "CREATE INDEX sms_outbox_expired_lease_idx
             ON sms_outbox (send_lease_expires_at)
             WHERE state = 'sending'",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_outbox');
    }
};
