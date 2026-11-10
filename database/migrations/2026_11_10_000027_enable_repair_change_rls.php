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
        DB::statement('ALTER TABLE repair_changes ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE repair_changes FORCE ROW LEVEL SECURITY');

        DB::statement(<<<'SQL'
            CREATE POLICY repair_changes_tenant_isolation ON repair_changes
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
        DB::statement('DROP POLICY IF EXISTS repair_changes_tenant_isolation ON repair_changes');
        DB::statement('ALTER TABLE repair_changes NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE repair_changes DISABLE ROW LEVEL SECURITY');
    }
};
