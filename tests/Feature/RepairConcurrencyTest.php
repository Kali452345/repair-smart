<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Shop;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RepairConcurrencyTest extends TestCase
{
    public function test_branch_row_lock_serializes_display_number_allocation(): void
    {
        config([
            'database.connections.pgsql_concurrent' => config('database.connections.pgsql'),
        ]);
        DB::purge('pgsql_concurrent');

        $shop = Shop::factory()->create();
        $branch = app(TenantContext::class)->run(
            $shop->id,
            fn () => Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Concurrent Main']),
        );

        $first = DB::connection();
        $second = DB::connection('pgsql_concurrent');

        try {
            $first->beginTransaction();
            $first->selectOne("select set_config('app.shop_id', ?, true)", [$shop->id]);
            $locked = $first->table('branches')->where('id', $branch->id)->lockForUpdate()->first();

            $this->assertSame(1, (int) $locked->next_display_number);

            $second->beginTransaction();
            $second->selectOne("select set_config('app.shop_id', ?, true)", [$shop->id]);
            $second->statement("set local lock_timeout = '250ms'");

            try {
                $second->table('branches')->where('id', $branch->id)->lockForUpdate()->first();
                $this->fail('Expected the second connection to wait on the branch row lock.');
            } catch (QueryException $exception) {
                $this->assertSame('55P03', (string) $exception->getCode());
            }

            $second->rollBack();

            $first->table('branches')->where('id', $branch->id)->update(['next_display_number' => 2]);
            $first->commit();

            $second->beginTransaction();
            $second->selectOne("select set_config('app.shop_id', ?, true)", [$shop->id]);
            $next = $second->table('branches')->where('id', $branch->id)->lockForUpdate()->first();

            $this->assertSame(2, (int) $next->next_display_number);
            $second->table('branches')->where('id', $branch->id)->update(['next_display_number' => 3]);
            $second->commit();
        } finally {
            if ($first->transactionLevel() > 0) {
                $first->rollBack();
            }

            if ($second->transactionLevel() > 0) {
                $second->rollBack();
            }

            DB::purge('pgsql_concurrent');

            app(TenantContext::class)->run($shop->id, function () use ($branch): void {
                Branch::query()->whereKey($branch->id)->delete();
            });
            $shop->delete();
        }
    }
}
