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
        Schema::create('audit_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('branch_id')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('target_type', 80)->nullable();
            $table->string('target_id', 64)->nullable();
            $table->json('changed_fields')->nullable();
            $table->string('summary', 255)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['shop_id', 'created_at']);
            $table->index(['actor_user_id', 'created_at']);
            $table->index('action');
            $table->index('request_id');
            $table->foreign(['shop_id', 'branch_id'])
                ->references(['shop_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
        });

        DB::statement(
            'ALTER TABLE audit_events ADD CONSTRAINT audit_events_branch_requires_shop_check
             CHECK (branch_id IS NULL OR shop_id IS NOT NULL)',
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
