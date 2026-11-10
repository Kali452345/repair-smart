<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class TenantContextTest extends TestCase
{
    use DatabaseTransactions;

    public function test_one_connection_is_reused_and_context_is_cleared_between_shops(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);
        $context = app(TenantContext::class);
        $connectionIds = [];

        $this->assertNull($this->databaseShopId());

        $context->run($alpha->id, function (TenantContext $active) use (&$connectionIds, $alpha): void {
            $connectionIds[] = spl_object_id(DB::connection());
            $this->assertTrue($active->hasShop());
            $this->assertSame($alpha->id, $active->shopId());
            $this->assertSame($alpha->id, $active->requireShopId());
            $this->assertSame($alpha->id, $this->databaseShopId());
        });

        $this->assertFalse($context->hasShop());
        $this->assertNull($context->shopId());
        $this->assertNull($this->databaseShopId());

        $context->run($beta->id, function (TenantContext $active) use (&$connectionIds, $beta): void {
            $connectionIds[] = spl_object_id(DB::connection());
            $this->assertSame($beta->id, $active->shopId());
            $this->assertSame($beta->id, $this->databaseShopId());
        });

        $this->assertSame($connectionIds[0], $connectionIds[1]);
        $this->assertFalse($context->hasShop());
        $this->assertNull($context->shopId());
        $this->assertNull($this->databaseShopId());
    }

    public function test_exception_rolls_back_and_clears_the_tenant_context(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);
        $context = app(TenantContext::class);

        try {
            $context->run($alpha->id, function () use ($alpha): void {
                $this->assertSame($alpha->id, $this->databaseShopId());

                Shop::create([
                    'slug' => 'rolled-back-shop',
                    'name' => 'Rolled Back Shop',
                ]);

                throw new RuntimeException('Synthetic tenant failure.');
            });

            $this->fail('Expected the tenant callback exception to be rethrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Synthetic tenant failure.', $exception->getMessage());
        }

        $this->assertFalse($context->hasShop());
        $this->assertNull($context->shopId());
        $this->assertNull($this->databaseShopId());
        $this->assertDatabaseMissing('shops', ['slug' => 'rolled-back-shop']);

        $context->run($beta->id, function () use ($beta): void {
            $this->assertSame($beta->id, $this->databaseShopId());
        });
    }

    public function test_same_shop_reentry_reuses_the_active_context(): void
    {
        $shop = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $context = app(TenantContext::class);

        $context->run($shop->id, function () use ($context, $shop): void {
            $context->run($shop->id, function () use ($shop): void {
                $this->assertSame($shop->id, $this->databaseShopId());
            });

            $this->assertSame($shop->id, $this->databaseShopId());
        });

        $this->assertNull($context->shopId());
        $this->assertNull($this->databaseShopId());
    }

    public function test_nested_context_cannot_switch_shops(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);
        $context = app(TenantContext::class);

        try {
            $context->run($alpha->id, function () use ($context, $beta): void {
                $context->run($beta->id, fn () => null);
            });

            $this->fail('Expected switching shops inside one transaction to be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('A tenant transaction cannot switch shops.', $exception->getMessage());
        }

        $this->assertFalse($context->hasShop());
        $this->assertNull($context->shopId());
        $this->assertNull($this->databaseShopId());
    }

    public function test_require_shop_id_fails_without_context(): void
    {
        $context = app(TenantContext::class);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No tenant shop is active.');

        $context->requireShopId();
    }

    private function databaseShopId(): ?string
    {
        return DB::selectOne(
            "select nullif(current_setting('app.shop_id', true), '') as shop_id",
        )->shop_id;
    }
}
