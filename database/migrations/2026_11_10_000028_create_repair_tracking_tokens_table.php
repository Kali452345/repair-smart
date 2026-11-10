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
        Schema::create('repair_tracking_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('branch_id');
            $table->uuid('repair_id');
            $table->string('token_digest', 64)->unique();
            $table->text('token_ciphertext');
            $table->timestamp('rotated_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['shop_id', 'repair_id']);
            $table->index('token_digest');

            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'repair_id'])
                ->references(['shop_id', 'id'])
                ->on('repairs')
                ->restrictOnDelete();
        });

        DB::statement(
            'CREATE UNIQUE INDEX repair_tracking_tokens_current_unique
             ON repair_tracking_tokens (shop_id, repair_id)
             WHERE revoked_at IS NULL AND rotated_at IS NULL',
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_tracking_tokens');
    }
};
