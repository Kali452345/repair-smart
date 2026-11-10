<?php

namespace Tests\Feature;

use App\Filament\Platform\Resources\Shops\Pages\CreateShop;
use App\Models\AuditEvent;
use App\Models\Branch;
use App\Models\RepairStatus;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Shops\DefaultRepairStatuses;
use App\Shops\ShopLifecycle;
use App\Shops\ShopProvisioner;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class ShopProvisioningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_provisioning_creates_settings_first_branch_statuses_and_audit(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');

        $shop = app(ShopProvisioner::class)->provision(
            name: 'Gamma Repairs',
            slug: 'gamma-repairs',
            branchName: 'Gamma Main',
            actor: $actor,
        );

        $this->assertSame('gamma-repairs', $shop->slug);
        $this->assertTrue($shop->enabled);

        $this->assertSame(0, DB::table('shop_settings')->count());
        $this->assertSame(0, DB::table('repair_statuses')->count());

        app(TenantContext::class)->run($shop->id, function () use ($shop): void {
            $settings = ShopSettings::query()->where('shop_id', $shop->id)->sole();
            $branch = Branch::query()->where('shop_id', $shop->id)->sole();
            $statuses = RepairStatus::query()
                ->where('shop_id', $shop->id)
                ->orderBy('sort_order')
                ->get();

            $this->assertSame('#0F766E', $settings->brand_color);
            $this->assertTrue($settings->collection_sms_enabled);
            $this->assertSame(1, $settings->revision);
            $this->assertSame('Gamma Main', $branch->name);
            $this->assertTrue($branch->active);
            $this->assertCount(8, $statuses);
            $this->assertSame(
                array_column(DefaultRepairStatuses::STATUSES, 'key'),
                $statuses->pluck('key')->all(),
            );
        });

        $audit = AuditEvent::query()->where('action', 'shop.provisioned')->sole();

        $this->assertSame($shop->id, $audit->shop_id);
        $this->assertSame($actor->id, $audit->actor_user_id);
        $this->assertSame('shop', $audit->target_type);
        $this->assertSame($shop->id, $audit->target_id);
        $this->assertSame(['name', 'slug', 'settings', 'branch', 'statuses'], $audit->changed_fields);
        $this->assertNotNull($audit->branch_id);
    }

    public function test_two_shops_provision_independently(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $provisioner = app(ShopProvisioner::class);

        $gamma = $provisioner->provision('Gamma Repairs', 'gamma-repairs', 'Gamma Main', $actor);
        $delta = $provisioner->provision('Delta Repairs', 'delta-repairs', 'Delta Main', $actor);

        foreach ([$gamma, $delta] as $shop) {
            app(TenantContext::class)->run($shop->id, function () use ($shop): void {
                $this->assertSame(1, ShopSettings::query()->where('shop_id', $shop->id)->count());
                $this->assertSame(1, Branch::query()->where('shop_id', $shop->id)->count());
                $this->assertSame(8, RepairStatus::query()->where('shop_id', $shop->id)->count());
            });
        }

        $this->assertNotSame($gamma->id, $delta->id);
        $this->assertSame(2, AuditEvent::query()->where('action', 'shop.provisioned')->count());
    }

    public function test_duplicate_slug_is_rejected_without_creating_a_partial_shop(): void
    {
        $fixtures = TenantFixtures::create();
        $shopCount = Shop::query()->count();

        try {
            app(ShopProvisioner::class)->provision(
                name: 'Duplicate Alpha',
                slug: $fixtures->shop('alpha')->slug,
                branchName: 'Duplicate Main',
                actor: $fixtures->user('platform_admin'),
            );

            $this->fail('Expected duplicate slug validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('slug', $exception->errors());
        }

        $this->assertSame($shopCount, Shop::query()->count());
        $this->assertDatabaseMissing('shops', ['name' => 'Duplicate Alpha']);
        $this->assertSame(0, AuditEvent::query()->where('action', 'shop.provisioned')->count());
    }

    public function test_forced_rollback_leaves_no_shop_branch_statuses_or_audit(): void
    {
        $fixtures = TenantFixtures::create();
        $shopCount = Shop::query()->count();

        try {
            DB::transaction(function () use ($fixtures): void {
                app(ShopProvisioner::class)->provision(
                    name: 'Rollback Repairs',
                    slug: 'rollback-repairs',
                    branchName: 'Rollback Main',
                    actor: $fixtures->user('platform_admin'),
                );

                throw new RuntimeException('Forced provisioning rollback.');
            });

            $this->fail('Expected the forced rollback to throw.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Forced provisioning rollback.', $exception->getMessage());
        }

        $this->assertSame($shopCount, Shop::query()->count());
        $this->assertDatabaseMissing('shops', ['slug' => 'rollback-repairs']);
        $this->assertSame(0, AuditEvent::query()->where('action', 'shop.provisioned')->count());
    }

    public function test_suspended_shop_loses_access_and_reactivation_restores_it(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $actor = $fixtures->user('platform_admin');
        $resolver = app(ShopAccessResolver::class);
        $lifecycle = app(ShopLifecycle::class);

        $this->assertNotNull($resolver->resolve($owner, 'alpha-repairs'));

        $lifecycle->suspend($alpha, $actor);

        $this->assertFalse($alpha->fresh()->enabled);
        $this->assertNull($resolver->resolve($owner, 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($owner)->allows('view', $alpha));
        $this->actingAs($owner)->get('/shop/alpha-repairs')->assertForbidden();
        $this->actingAs($owner)->get('/account')->assertSee('No shop administration access is assigned to this account.');

        $suspended = AuditEvent::query()->where('action', 'shop.suspended')->sole();
        $this->assertSame($alpha->id, $suspended->shop_id);
        $this->assertSame($actor->id, $suspended->actor_user_id);
        $this->assertSame(['enabled'], $suspended->changed_fields);

        $lifecycle->reactivate($alpha, $actor);

        $this->assertTrue($alpha->fresh()->enabled);
        $this->assertNotNull($resolver->resolve($owner, 'alpha-repairs'));
        $this->assertTrue(Gate::forUser($owner)->allows('view', $alpha));
        $this->actingAs($owner)->get('/shop/alpha-repairs')->assertOk();

        $reactivated = AuditEvent::query()->where('action', 'shop.reactivated')->sole();
        $this->assertSame($alpha->id, $reactivated->shop_id);
        $this->assertSame($actor->id, $reactivated->actor_user_id);
        $this->assertSame(['enabled'], $reactivated->changed_fields);
    }

    public function test_platform_admin_can_open_shop_management_pages(): void
    {
        $fixtures = TenantFixtures::create();
        $admin = $fixtures->user('platform_admin');

        $this->actingAs($admin)->get('/platform/shops')->assertOk();
        $this->actingAs($admin)->get('/platform/shops/create')->assertOk();
    }

    public function test_platform_shop_resource_provisions_a_shop(): void
    {
        $fixtures = TenantFixtures::create();
        $this->actingAs($fixtures->user('platform_admin'));

        Filament::setCurrentPanel(Filament::getPanel('platform'));

        Livewire::test(CreateShop::class)
            ->fillForm([
                'name' => 'Livewire Repairs',
                'slug' => 'livewire-repairs',
                'branch_name' => 'Livewire Main',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $shop = Shop::query()->where('slug', 'livewire-repairs')->sole();

        $this->assertTrue($shop->enabled);
        $this->assertDatabaseHas('audit_events', [
            'action' => 'shop.provisioned',
            'shop_id' => $shop->id,
        ]);
    }
}
