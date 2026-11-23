<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_quotes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('shop_id');
            $table->uuid('repair_id');
            $table->unsignedInteger('revision');
            $table->unsignedInteger('amount');
            $table->string('scope', 500);
            $table->string('state', 16);
            $table->foreignUuid('tracking_id')->constrained('repair_tracking_tokens');
            $table->string('link_digest', 64)->unique();
            $table->text('link_secret');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['shop_id', 'repair_id', 'revision']);
            $table->foreign(['shop_id', 'repair_id'])->references(['shop_id', 'id'])->on('repairs');
        });
        Schema::create('repair_payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('shop_id');
            $table->uuid('repair_id');
            $table->integer('amount');
            $table->string('method', 8);
            $table->text('reference')->nullable();
            $table->string('reference_digest', 64)->nullable();
            $table->uuid('reverses_id')->nullable()->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at');
            $table->unique(['shop_id', 'reference_digest']);
            $table->index(['shop_id', 'repair_id', 'created_at']);
            $table->unique(['shop_id', 'repair_id', 'id']);
            $table->foreign(['shop_id', 'repair_id'])->references(['shop_id', 'id'])->on('repairs');
        });

        Schema::table('repair_payments', function (Blueprint $table): void {
            $table->foreign(['shop_id', 'repair_id', 'reverses_id'])->references(['shop_id', 'repair_id', 'id'])->on('repair_payments');
        });

        DB::statement("ALTER TABLE repair_quotes ADD CHECK (amount BETWEEN 0 AND 100000000 AND revision > 0 AND state IN ('pending', 'accepted', 'declined', 'superseded'))");
        DB::statement("ALTER TABLE repair_payments ADD CHECK (abs(amount) BETWEEN 1 AND 100000000 AND method IN ('cash', 'momo') AND ((amount > 0) = (reverses_id IS NULL)))");
        foreach (['repair_quotes', 'repair_payments'] as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY tenant_isolation ON {$table} USING (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid) WITH CHECK (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid)");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_payments');
        Schema::dropIfExists('repair_quotes');
    }
};
