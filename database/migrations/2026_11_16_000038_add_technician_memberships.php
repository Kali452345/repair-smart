<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['shop_memberships', 'shop_invitations'] as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_role_check");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_role_check CHECK (role IN ('owner', 'front_desk', 'technician'))");
        }
    }

    public function down(): void
    {
        foreach (['shop_memberships', 'shop_invitations'] as $table) {
            if (DB::table($table)->where('role', 'technician')->exists()) {
                throw new RuntimeException('Remove technician memberships/invitations explicitly before reverting their role constraint.');
            }
        }
        foreach (['shop_memberships', 'shop_invitations'] as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_role_check");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_role_check CHECK (role IN ('owner', 'front_desk'))");
        }
    }
};
