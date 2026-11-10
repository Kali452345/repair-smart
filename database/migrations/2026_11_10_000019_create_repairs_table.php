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
        Schema::create('repairs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('branch_id');
            $table->uuid('customer_id');
            $table->uuid('device_id');
            $table->unsignedBigInteger('display_number');
            $table->string('status_key', 40);
            $table->unsignedInteger('version')->default(1);
            $table->string('complaint', 500);
            $table->string('condition_note', 250)->nullable();
            $table->boolean('sms_opt_in')->default(false);
            $table->string('sms_recipient_phone', 16)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'id']);
            $table->unique(['branch_id', 'display_number']);
            $table->index(['shop_id', 'branch_id', 'updated_at', 'id']);
            $table->index(['shop_id', 'customer_id']);
            $table->index(['shop_id', 'device_id']);
            $table->index(['shop_id', 'status_key']);

            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'customer_id'])
                ->references(['shop_id', 'id'])
                ->on('customers')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'customer_id', 'device_id'])
                ->references(['shop_id', 'customer_id', 'id'])
                ->on('devices')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'status_key'])
                ->references(['shop_id', 'key'])
                ->on('repair_statuses')
                ->restrictOnDelete();
        });

        DB::statement('ALTER TABLE repairs ADD CONSTRAINT repairs_display_number_check CHECK (display_number > 0)');
        DB::statement('ALTER TABLE repairs ADD CONSTRAINT repairs_version_check CHECK (version > 0)');
        DB::statement(
            "ALTER TABLE repairs ADD CONSTRAINT repairs_sms_recipient_phone_check
             CHECK (sms_recipient_phone IS NULL OR sms_recipient_phone ~ '^\\+[1-9][0-9]{7,14}$')",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repairs');
    }
};
