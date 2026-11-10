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
        Schema::create('devices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('customer_id');
            $table->string('device_type', 40);
            $table->string('make', 40);
            $table->string('model', 40);
            $table->string('lock_state', 16)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'id']);
            $table->index(['shop_id', 'customer_id']);
            $table->foreign(['shop_id', 'customer_id'])
                ->references(['shop_id', 'id'])
                ->on('customers')
                ->restrictOnDelete();
        });

        DB::statement(
            "ALTER TABLE devices ADD CONSTRAINT devices_lock_state_check
             CHECK (lock_state IS NULL OR lock_state IN ('unknown', 'locked', 'unlocked'))",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
