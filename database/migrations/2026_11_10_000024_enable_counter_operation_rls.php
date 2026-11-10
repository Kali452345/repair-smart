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
        DB::statement('ALTER TABLE counter_operations ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE counter_operations FORCE ROW LEVEL SECURITY');

        DB::statement(<<<'SQL'
            CREATE POLICY counter_operations_tenant_isolation ON counter_operations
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
        DB::statement('DROP POLICY IF EXISTS counter_operations_tenant_isolation ON counter_operations');
        DB::statement('ALTER TABLE counter_operations NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE counter_operations DISABLE ROW LEVEL SECURITY');
    }
};
