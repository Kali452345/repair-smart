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
        DB::statement('ALTER TABLE branches ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE branches FORCE ROW LEVEL SECURITY');

        DB::statement(<<<'SQL'
            CREATE POLICY branches_tenant_isolation ON branches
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
        DB::statement('DROP POLICY IF EXISTS branches_tenant_isolation ON branches');
        DB::statement('ALTER TABLE branches NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE branches DISABLE ROW LEVEL SECURITY');
    }
};
