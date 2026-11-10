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
        Schema::create('repair_statuses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->string('key', 40);
            $table->string('staff_label', 80);
            $table->string('public_label', 80);
            $table->unsignedSmallInteger('sort_order');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['shop_id', 'key']);
            $table->unique(['shop_id', 'id']);
            $table->index(['shop_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_statuses');
    }
};
