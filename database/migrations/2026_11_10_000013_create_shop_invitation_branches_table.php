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
        Schema::create('shop_invitation_branches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('invitation_id');
            $table->uuid('branch_id');
            $table->timestamps();

            $table->foreign(['shop_id', 'invitation_id'])
                ->references(['shop_id', 'id'])
                ->on('shop_invitations')
                ->cascadeOnDelete();
            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();

            $table->unique(['invitation_id', 'branch_id']);
            $table->index(['shop_id', 'invitation_id']);
            $table->index(['shop_id', 'branch_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shop_invitation_branches');
    }
};
