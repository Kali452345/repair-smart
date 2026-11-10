<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE repair_tracking_tokens ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE repair_tracking_tokens FORCE ROW LEVEL SECURITY');

        DB::statement(<<<'SQL'
            CREATE POLICY repair_tracking_tokens_tenant_isolation ON repair_tracking_tokens
                FOR ALL
                USING (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid)
                WITH CHECK (shop_id = nullif(current_setting('app.shop_id', true), '')::uuid)
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP POLICY IF EXISTS repair_tracking_tokens_tenant_isolation ON repair_tracking_tokens');
        DB::statement('ALTER TABLE repair_tracking_tokens NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE repair_tracking_tokens DISABLE ROW LEVEL SECURITY');
    }
};
