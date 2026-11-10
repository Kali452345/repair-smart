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
        Schema::create('branches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->boolean('active')->default(true);
            $table->timestamps();

            // Referenced by shop-matching composite foreign keys.
            $table->unique(['shop_id', 'id']);
            $table->index(['shop_id', 'active']);
        });

        // A branch name identifies an active branch within its shop. Inactive
        // branches stay for history and do not block a future active name.
        DB::statement('CREATE UNIQUE INDEX branches_shop_id_name_active_unique ON branches (shop_id, lower(name)) WHERE active');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
