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
        Schema::create('repair_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('branch_id');
            $table->unsignedBigInteger('seq');
            $table->string('kind', 16);
            $table->uuid('repair_id');
            $table->unsignedInteger('repair_version');
            $table->json('projection')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['branch_id', 'seq']);
            $table->index(['shop_id', 'branch_id', 'seq']);
            $table->index(['shop_id', 'repair_id']);

            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'repair_id'])
                ->references(['shop_id', 'id'])
                ->on('repairs')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_changes');
    }
};
