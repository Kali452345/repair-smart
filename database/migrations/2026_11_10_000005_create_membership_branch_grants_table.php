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
        Schema::create('membership_branch_grants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('membership_id');
            $table->uuid('branch_id');
            $table->timestamps();

            // Both references carry the same shop_id, so a membership can only
            // be granted a branch that belongs to its own shop.
            $table->foreign(['shop_id', 'membership_id'])
                ->references(['shop_id', 'id'])
                ->on('shop_memberships')
                ->cascadeOnDelete();
            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->cascadeOnDelete();

            $table->unique(['membership_id', 'branch_id']);
            $table->index(['shop_id', 'membership_id']);
            $table->index(['shop_id', 'branch_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_branch_grants');
    }
};
