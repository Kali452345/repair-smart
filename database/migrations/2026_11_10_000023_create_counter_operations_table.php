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
        Schema::create('counter_operations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('branch_id');
            $table->uuid('op_id');
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('command_type', 40);
            $table->string('command_digest', 64);
            $table->uuid('repair_id')->nullable();
            $table->json('result');
            $table->timestamp('accepted_at');
            $table->timestamps();

            // Operation IDs are unique within a shop. A replay presented under a
            // different branch is a scope mismatch, not a new operation.
            $table->unique(['shop_id', 'op_id']);
            $table->index(['shop_id', 'branch_id', 'accepted_at']);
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
        Schema::dropIfExists('counter_operations');
    }
};
