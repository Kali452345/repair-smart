<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\User;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantDirectoryTest extends TestCase
{
    use DatabaseTransactions;

    public function test_directory_records_use_uuids_and_relationships(): void
    {
        $shop = Shop::factory()->create([
            'slug' => 'alpha-repairs',
            'name' => 'Alpha Repairs',
        ]);
        $user = User::factory()->create([
            'is_platform_admin' => true,
            'enabled' => false,
        ]);
        $membership = ShopMembership::factory()->owner()->create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
        ]);

        app(TenantContext::class)->run($shop->id, function () use ($shop, $user, $membership): void {
            $branch = Branch::factory()->create([
                'shop_id' => $shop->id,
                'name' => 'Alpha Main',
            ]);
            $grant = MembershipBranchGrant::create([
                'shop_id' => $shop->id,
                'membership_id' => $membership->id,
                'branch_id' => $branch->id,
            ]);

            $this->assertTrue(Str::isUuid($shop->id));
            $this->assertTrue(Str::isUuid($branch->id));
            $this->assertTrue(Str::isUuid($membership->id));
            $this->assertTrue(Str::isUuid($grant->id));
            $this->assertSame(MembershipRole::Owner, $membership->fresh()->role);
            $this->assertTrue($user->fresh()->is_platform_admin);
            $this->assertFalse($user->fresh()->enabled);
            $this->assertTrue($grant->branch->is($branch));
            $this->assertTrue($grant->membership->is($membership));
            $this->assertTrue($shop->branches->contains($branch));
        });
    }

    public function test_branch_grant_cannot_reference_another_shops_branch(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);
        $membership = ShopMembership::factory()->owner()->create([
            'shop_id' => $alpha->id,
        ]);
        $betaBranch = $this->createBranch($beta, 'Beta Main');

        $this->assertForeignKeyViolation(
            fn () => MembershipBranchGrant::create([
                'shop_id' => $alpha->id,
                'membership_id' => $membership->id,
                'branch_id' => $betaBranch->id,
            ]),
            'membership_branch_grants_shop_id_branch_id_foreign',
        );
    }

    public function test_branch_grant_cannot_reference_another_shops_membership(): void
    {
        $alpha = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $beta = Shop::factory()->create(['slug' => 'beta-repairs']);
        $betaMembership = ShopMembership::factory()->owner()->create([
            'shop_id' => $beta->id,
        ]);
        $alphaBranch = $this->createBranch($alpha, 'Alpha Main');

        $this->assertForeignKeyViolation(
            fn () => MembershipBranchGrant::create([
                'shop_id' => $alpha->id,
                'membership_id' => $betaMembership->id,
                'branch_id' => $alphaBranch->id,
            ]),
            'membership_branch_grants_shop_id_membership_id_foreign',
        );
    }

    public function test_active_branch_names_are_unique_within_a_shop(): void
    {
        $shop = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $otherShop = Shop::factory()->create(['slug' => 'beta-repairs']);

        app(TenantContext::class)->run($shop->id, function () use ($shop): void {
            Branch::factory()->create([
                'shop_id' => $shop->id,
                'name' => 'Main Branch',
            ]);

            try {
                DB::transaction(fn () => Branch::factory()->create([
                    'shop_id' => $shop->id,
                    'name' => 'main branch',
                ]));
                $this->fail('Expected a PostgreSQL unique violation for the active branch name.');
            } catch (QueryException $exception) {
                $this->assertSame('23505', (string) $exception->getCode());
            }
        });

        app(TenantContext::class)->run($otherShop->id, fn () => Branch::factory()->create([
            'shop_id' => $otherShop->id,
            'name' => 'Main Branch',
        ]));
    }

    public function test_membership_is_unique_per_shop_and_user(): void
    {
        $shop = Shop::factory()->create(['slug' => 'alpha-repairs']);
        $user = User::factory()->create();

        ShopMembership::factory()->create([
            'shop_id' => $shop->id,
            'user_id' => $user->id,
        ]);

        try {
            DB::transaction(fn () => ShopMembership::factory()->create([
                'shop_id' => $shop->id,
                'user_id' => $user->id,
            ]));
            $this->fail('Expected a PostgreSQL unique violation for the shop membership.');
        } catch (QueryException $exception) {
            $this->assertSame('23505', (string) $exception->getCode());
        }
    }

    public function test_shop_slug_format_is_enforced(): void
    {
        try {
            DB::transaction(fn () => Shop::factory()->create([
                'slug' => 'Alpha Repairs',
            ]));
            $this->fail('Expected a PostgreSQL check violation for the shop slug.');
        } catch (QueryException $exception) {
            $this->assertSame('23514', (string) $exception->getCode());
        }
    }

    private function createBranch(Shop $shop, string $name): Branch
    {
        return app(TenantContext::class)->run(
            $shop->id,
            fn () => Branch::factory()->create([
                'shop_id' => $shop->id,
                'name' => $name,
            ]),
        );
    }

    private function assertForeignKeyViolation(Closure $callback, string $constraint): void
    {
        try {
            DB::transaction($callback);
            $this->fail("Expected a PostgreSQL foreign key violation on {$constraint}.");
        } catch (QueryException $exception) {
            $this->assertSame('23503', (string) $exception->getCode());
            $this->assertStringContainsString($constraint, $exception->getMessage());
        }
    }
}
