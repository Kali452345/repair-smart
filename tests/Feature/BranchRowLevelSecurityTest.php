<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Shop;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BranchRowLevelSecurityTest extends TestCase
{
    use DatabaseTransactions;

    private TenantContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->context = app(TenantContext::class);
    }

    public function test_runtime_role_is_not_the_table_owner_or_a_bypass_role(): void
    {
        $role = DB::selectOne(
            'select current_user as role_name, rolsuper::int as is_super, rolbypassrls::int as bypasses
             from pg_roles where rolname = current_user',
        );

        $this->assertSame('repair_smart_runtime', $role->role_name);
        $this->assertSame(0, (int) $role->is_super);
        $this->assertSame(0, (int) $role->bypasses);

        $table = DB::selectOne(
            "select pg_get_userbyid(relowner) as owner,
                    relrowsecurity::int as rls_enabled,
                    relforcerowsecurity::int as rls_forced
             from pg_class where oid = 'branches'::regclass",
        );

        $this->assertNotSame('repair_smart_runtime', $table->owner);
        $this->assertSame(1, (int) $table->rls_enabled);
        $this->assertSame(1, (int) $table->rls_forced);
    }

    public function test_direct_sql_without_context_sees_no_branches_and_cannot_insert(): void
    {
        [$alpha, , $alphaBranch] = $this->createDirectory();

        $this->assertNull($this->databaseShopId());
        $this->assertSame(0, DB::table('branches')->count());
        $this->assertNull(DB::selectOne('select * from branches where id = ?', [$alphaBranch->id]));

        try {
            DB::transaction(fn () => DB::table('branches')->insert([
                'id' => Str::uuid7()->toString(),
                'shop_id' => $alpha->id,
                'name' => 'No Context Branch',
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $this->fail('Expected a row-level security violation for an insert without context.');
        } catch (QueryException $exception) {
            $this->assertSame('42501', (string) $exception->getCode());
            $this->assertStringContainsString('row-level security', $exception->getMessage());
        }
    }

    public function test_an_empty_context_setting_also_sees_no_branches(): void
    {
        $this->createDirectory();

        DB::selectOne("select set_config('app.shop_id', '', true)");

        $this->assertSame(0, DB::table('branches')->count());
    }

    public function test_an_unknown_shop_context_sees_no_branches(): void
    {
        $this->createDirectory();

        $this->context->run(Str::uuid7()->toString(), function (): void {
            $this->assertSame(0, DB::table('branches')->count());
        });
    }

    public function test_context_sees_only_its_own_shop_without_an_explicit_filter(): void
    {
        [$alpha, $beta, $alphaBranch, $betaBranch] = $this->createDirectory();

        $this->context->run($alpha->id, function () use ($alphaBranch, $betaBranch): void {
            $this->assertSame(1, Branch::query()->count());
            $this->assertTrue(Branch::query()->whereKey($alphaBranch->id)->exists());
            $this->assertFalse(Branch::query()->whereKey($betaBranch->id)->exists());
            $this->assertNull(DB::selectOne('select * from branches where id = ?', [$betaBranch->id]));
        });

        $this->context->run($beta->id, function () use ($alphaBranch, $betaBranch): void {
            $this->assertSame(1, Branch::query()->count());
            $this->assertTrue(Branch::query()->whereKey($betaBranch->id)->exists());
            $this->assertFalse(Branch::query()->whereKey($alphaBranch->id)->exists());
        });
    }

    public function test_cross_shop_insert_is_rejected(): void
    {
        [$alpha, $beta] = $this->createDirectory();

        $this->context->run($alpha->id, function () use ($beta): void {
            try {
                DB::transaction(fn () => DB::table('branches')->insert([
                    'id' => Str::uuid7()->toString(),
                    'shop_id' => $beta->id,
                    'name' => 'Cross Shop Branch',
                    'active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));

                $this->fail('Expected a row-level security violation for a cross-shop insert.');
            } catch (QueryException $exception) {
                $this->assertSame('42501', (string) $exception->getCode());
                $this->assertStringContainsString('row-level security', $exception->getMessage());
            }
        });
    }

    public function test_cross_shop_update_is_not_visible_and_cannot_move_a_branch(): void
    {
        [$alpha, $beta, $alphaBranch, $betaBranch] = $this->createDirectory();

        $this->context->run($alpha->id, function () use ($alphaBranch, $betaBranch): void {
            $this->assertSame(0, DB::table('branches')
                ->where('id', $betaBranch->id)
                ->update(['name' => 'Changed By Alpha']));

            try {
                DB::transaction(fn () => DB::table('branches')
                    ->where('id', $alphaBranch->id)
                    ->update(['shop_id' => $betaBranch->shop_id]));

                $this->fail('Expected a row-level security violation when moving a branch to another shop.');
            } catch (QueryException $exception) {
                $this->assertSame('42501', (string) $exception->getCode());
                $this->assertStringContainsString('row-level security', $exception->getMessage());
            }
        });

        $this->context->run($beta->id, function () use ($betaBranch): void {
            $this->assertSame('Beta Main', DB::table('branches')
                ->where('id', $betaBranch->id)
                ->value('name'));
        });
    }

    /**
     * @return array{Shop, Shop, Branch, Branch}
     */
    private function createDirectory(): array
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);

        $alphaBranch = $this->context->run(
            $alpha->id,
            fn () => Branch::factory()->create([
                'shop_id' => $alpha->id,
                'name' => 'Alpha Main',
            ]),
        );

        $betaBranch = $this->context->run(
            $beta->id,
            fn () => Branch::factory()->create([
                'shop_id' => $beta->id,
                'name' => 'Beta Main',
            ]),
        );

        return [$alpha, $beta, $alphaBranch, $betaBranch];
    }

    private function databaseShopId(): ?string
    {
        return DB::selectOne(
            "select nullif(current_setting('app.shop_id', true), '') as shop_id",
        )->shop_id;
    }
}
