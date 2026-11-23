<?php

namespace App\Operations;

use Illuminate\Support\Facades\DB;
use Throwable;

final class DatabaseSafety
{
    public const TENANT_TABLES = [
        'branches', 'shop_settings', 'repair_statuses', 'customers', 'devices',
        'repairs', 'repair_status_events', 'counter_operations', 'repair_changes',
        'repair_tracking_tokens', 'sms_outbox', 'repair_unlocks',
    ];

    /** Read catalogs only; never attempt DDL or use the migrator connection. */
    public function checks(): array
    {
        try {
            if (DB::connection()->getDriverName() !== 'pgsql') {
                return [Check::result('database_safety', false, 'Use the restricted PostgreSQL runtime connection.')];
            }

            $role = DB::selectOne('select rolsuper::int as super, rolbypassrls::int as bypass,
                has_schema_privilege(current_user, current_schema(), \'CREATE\')::int as can_create,
                exists(select 1 from pg_roles privileged where (privileged.rolsuper or privileged.rolbypassrls)
                    and pg_has_role(current_user, privileged.oid, \'MEMBER\'))::int as can_assume_bypass
                from pg_roles where rolname = current_user');
            $tables = DB::table('pg_class as c')
                ->join('pg_namespace as n', 'n.oid', '=', 'c.relnamespace')
                ->where('n.nspname', 'public')
                ->whereIn('c.relname', self::TENANT_TABLES)
                ->selectRaw('c.relname, c.relrowsecurity::int as enabled, c.relforcerowsecurity::int as forced,
                    pg_has_role(current_user, c.relowner, \'MEMBER\')::int as owned')
                ->get();
            $unsafe = $tables->filter(fn ($table) => ! $table->enabled || ! $table->forced || $table->owned)->count();
            $context = DB::selectOne("select nullif(current_setting('app.shop_id', true), '') as shop");

            return [
                Check::result('runtime_role', $role && ! $role->super && ! $role->bypass && ! $role->can_create && ! $role->can_assume_bypass,
                    'Use a non-owner runtime role without superuser, BYPASSRLS, or schema CREATE.'),
                Check::result('tenant_rls', $tables->count() === count(self::TENANT_TABLES) && $unsafe === 0,
                    'Apply all migrations and forced RLS policies with the separate migrator.',
                    ['expected_tables' => count(self::TENANT_TABLES), 'found_tables' => $tables->count(), 'unsafe_tables' => $unsafe]),
                Check::result('tenant_context_clear', $context->shop === null,
                    'Run operations outside an active tenant context; investigate leaked session settings.'),
            ];
        } catch (Throwable) {
            // Connection errors may embed credentials, hosts or SQL. Never print them.
            return [Check::result('database_safety', false, 'Check PostgreSQL connectivity and runtime permissions privately.')];
        }
    }
}
