<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repair_unlocks', function (Blueprint $table) {
            $table->uuid('repair_id')->primary();
            $table->foreignUuid('shop_id')->constrained()->restrictOnDelete();
            $table->string('kind', 12);
            $table->text('unlock_value');
            $table->foreignId('consented_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->foreign(['shop_id', 'repair_id'])->references(['shop_id', 'id'])->on('repairs')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE repair_unlocks ADD CONSTRAINT repair_unlocks_kind_check CHECK (kind IN ('pin','pattern','password'))");
        DB::statement('ALTER TABLE repair_unlocks ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE repair_unlocks FORCE ROW LEVEL SECURITY');
        DB::statement(<<<'SQL'
            CREATE POLICY repair_unlocks_tenant_isolation ON repair_unlocks
                FOR ALL
                USING (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid)
                WITH CHECK (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_unlocks');
    }
};
