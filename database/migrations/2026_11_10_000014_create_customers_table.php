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
        Schema::create('customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('phone', 16)->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'id']);
            $table->index(['shop_id', 'phone']);
        });

        DB::statement(
            "ALTER TABLE customers ADD CONSTRAINT customers_phone_e164_check
             CHECK (phone IS NULL OR phone ~ '^\\+[1-9][0-9]{7,14}$')",
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
