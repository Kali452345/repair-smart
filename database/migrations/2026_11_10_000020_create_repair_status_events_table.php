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
        Schema::create('repair_status_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->uuid('branch_id');
            $table->uuid('repair_id');
            $table->unsignedInteger('repair_version');
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('public_label', 80);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['repair_id', 'repair_version']);
            $table->index(['shop_id', 'branch_id', 'created_at']);

            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'repair_id'])
                ->references(['shop_id', 'id'])
                ->on('repairs')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'from_status'])
                ->references(['shop_id', 'key'])
                ->on('repair_statuses')
                ->restrictOnDelete();
            $table->foreign(['shop_id', 'to_status'])
                ->references(['shop_id', 'key'])
                ->on('repair_statuses')
                ->restrictOnDelete();
        });

        DB::statement('ALTER TABLE repair_status_events ADD CONSTRAINT repair_status_events_version_check CHECK (repair_version > 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repair_status_events');
    }
};
