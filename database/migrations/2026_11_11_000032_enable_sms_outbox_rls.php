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
        DB::statement('ALTER TABLE sms_outbox ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE sms_outbox FORCE ROW LEVEL SECURITY');

        DB::statement(<<<'SQL'
            CREATE POLICY sms_outbox_tenant_isolation ON sms_outbox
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
        DB::statement('DROP POLICY IF EXISTS sms_outbox_tenant_isolation ON sms_outbox');
        DB::statement('ALTER TABLE sms_outbox NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE sms_outbox DISABLE ROW LEVEL SECURITY');
    }
};
