<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Filament\Shop\Resources\Branches\Pages\CreateBranch;
use App\Invitations\InvitationIssuer;
use App\Models\AuditEvent;
use App\Models\Branch;
use App\Shops\BranchManager;
use App\Shops\ShopLifecycle;
use App\Shops\ShopProvisioner;
use App\Shops\StaffManager;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class BranchLifecycleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_can_create_rename_deactivate_and_reactivate_a_branch(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $manager = app(BranchManager::class);

        $branch = $manager->create($alpha, 'Alpha Depot', $owner);

        $this->assertTrue($branch->active);

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $this->assertDatabaseHas('branches', [
                'shop_id' => $alpha->id,
                'name' => 'Alpha Depot',
                'active' => true,
            ]);
        });

        $manager->rename($branch, 'Alpha Depot Two', $owner);
        $this->assertSame('Alpha Depot Two', $branch->name);

        $manager->deactivate($branch, $owner);
        $this->assertFalse($branch->active);

        $manager->reactivate($branch, $owner);
        $this->assertTrue($branch->active);

        $this->assertSame(1, AuditEvent::query()->where('action', 'branch.created')->count());
        $this->assertSame(1, AuditEvent::query()->where('action', 'branch.renamed')->count());
        $this->assertSame(1, AuditEvent::query()->where('action', 'branch.deactivated')->count());
        $this->assertSame(1, AuditEvent::query()->where('action', 'branch.reactivated')->count());
    }

    public function test_duplicate_active_branch_name_is_rejected(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');

        try {
            app(BranchManager::class)->create($alpha, 'Alpha Main', $owner);
            $this->fail('Expected the active branch name to be unique.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }
    }

    public function test_deactivating_a_branch_removes_staff_access_but_keeps_the_grant_row(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');
        $membership = $fixtures->membership('alpha_main_desk');
        $branch = $fixtures->branch('alpha_main');
        $resolver = app(ShopAccessResolver::class);

        $this->assertNotNull($resolver->resolve($desk, 'alpha-repairs'));

        app(BranchManager::class)->deactivate($branch, $owner);

        $this->assertFalse($branch->active);
        $this->assertDatabaseHas('membership_branch_grants', [
            'shop_id' => $alpha->id,
            'membership_id' => $membership->id,
            'branch_id' => $branch->id,
        ]);
        $this->assertNull($resolver->resolve($desk, 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($desk)->allows('operate', $branch));

        app(BranchManager::class)->reactivate($branch, $owner);

        $this->assertNotNull($resolver->resolve($desk, 'alpha-repairs'));
        $this->assertTrue(Gate::forUser($desk)->allows('operate', $branch));
    }

    public function test_the_only_active_branch_cannot_be_deactivated_unless_the_shop_is_suspended(): void
    {
        $fixtures = TenantFixtures::create();
        $actor = $fixtures->user('platform_admin');
        $shop = app(ShopProvisioner::class)->provision(
            name: 'Single Branch Repairs',
            slug: 'single-branch-repairs',
            branchName: 'Single Main',
            actor: $actor,
        );

        $branch = app(TenantContext::class)->run(
            $shop->id,
            fn () => Branch::query()->where('shop_id', $shop->id)->sole(),
        );

        try {
            app(BranchManager::class)->deactivate($branch, $actor);
            $this->fail('Expected the only active branch to be protected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('branch', $exception->errors());
        }

        $this->assertTrue($branch->active);

        app(ShopLifecycle::class)->suspend($shop, $actor);

        $branch = app(TenantContext::class)->run($shop->id, fn () => $branch->fresh());

        app(BranchManager::class)->deactivate($branch, $actor);

        $this->assertFalse($branch->active);
    }

    public function test_inactive_branch_cannot_be_renamed_selected_or_used_for_new_grants(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $membership = $fixtures->membership('alpha_main_desk');
        $branch = $fixtures->branch('alpha_main');

        app(BranchManager::class)->deactivate($branch, $owner);

        try {
            app(BranchManager::class)->rename($branch, 'Stale Rename', $owner);
            $this->fail('Expected inactive branch rename to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('branch', $exception->errors());
        }

        try {
            app(StaffManager::class)->syncGrants($membership, [$branch->id], $owner);
            $this->fail('Expected inactive branch grant selection to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('branch_ids', $exception->errors());
        }

        try {
            app(InvitationIssuer::class)->issue(
                shop: $alpha,
                role: MembershipRole::FrontDesk,
                email: 'inactive.branch@example.test',
                creator: $owner,
                branchIds: [$branch->id],
            );
            $this->fail('Expected inactive branch invitation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('branch_ids', $exception->errors());
        }
    }

    public function test_owner_panel_branch_pages_and_create_action_work(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/branches')
            ->assertOk()
            ->assertSee('Alpha Main');

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/branches/create')
            ->assertOk();

        $this->actingAs($desk)
            ->get('/shop/alpha-repairs/branches')
            ->assertForbidden();

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($alpha);

        Livewire::test(CreateBranch::class)
            ->fillForm(['name' => 'Livewire Branch'])
            ->call('create')
            ->assertHasNoFormErrors();

        app(TenantContext::class)->run($alpha->id, function () use ($alpha): void {
            $this->assertDatabaseHas('branches', [
                'shop_id' => $alpha->id,
                'name' => 'Livewire Branch',
                'active' => true,
            ]);
        });
    }
}
