<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Filament\Shop\Pages\InviteStaff;
use App\Models\AuditEvent;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\ShopInvitation;
use App\Models\ShopInvitationBranch;
use App\Models\ShopMembership;
use App\Models\User;
use App\Shops\StaffManager;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_owner_can_invite_main_only_front_desk_and_staff_receives_the_grant(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $alphaMain = $fixtures->branch('alpha_main');
        $alphaAnnex = $fixtures->branch('alpha_annex');

        $issued = app(StaffManager::class)->inviteFrontDesk(
            shop: $alpha,
            email: 'new.desk@example.test',
            branchIds: [$alphaMain->id],
            actor: $owner,
        );

        $this->assertDatabaseHas('shop_invitation_branches', [
            'shop_id' => $alpha->id,
            'invitation_id' => $issued->invitation->id,
            'branch_id' => $alphaMain->id,
        ]);

        $this->post(route('invite.redeem', ['token' => $issued->token]), [
            'name' => 'New Desk',
            'password' => 'invitation-password-123',
            'password_confirmation' => 'invitation-password-123',
        ])->assertRedirect('/login');

        $desk = User::query()->where('email', 'new.desk@example.test')->sole();
        $membership = ShopMembership::query()
            ->where('shop_id', $alpha->id)
            ->where('user_id', $desk->id)
            ->sole();

        $this->assertSame(MembershipRole::FrontDesk, $membership->role);
        $this->assertTrue($membership->enabled);
        $this->assertDatabaseHas('membership_branch_grants', [
            'shop_id' => $alpha->id,
            'membership_id' => $membership->id,
            'branch_id' => $alphaMain->id,
            'enabled' => true,
        ]);

        $access = app(ShopAccessResolver::class)->resolve($desk, 'alpha-repairs');

        $this->assertNotNull($access);
        $this->assertSame([$alphaMain->id], $access->branchIds()->all());
        $this->assertTrue(Gate::forUser($desk)->allows('operate', $alphaMain));
        $this->assertFalse(Gate::forUser($desk)->allows('operate', $alphaAnnex));
    }

    public function test_revoking_a_grant_removes_access_immediately(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $desk = $fixtures->user('alpha_main_desk');
        $membership = $fixtures->membership('alpha_main_desk');
        $grant = $fixtures->grant('alpha_main_desk');
        $resolver = app(ShopAccessResolver::class);

        $this->assertNotNull($resolver->resolve($desk, 'alpha-repairs'));

        app(StaffManager::class)->setGrantEnabled($grant, false, $owner);

        $this->assertNull($resolver->resolve($desk, 'alpha-repairs'));
        $this->assertFalse(Gate::forUser($desk)->allows('operate', $fixtures->branch('alpha_main')));

        app(StaffManager::class)->setGrantEnabled($grant->fresh(), true, $owner);

        $access = $resolver->resolve($desk, 'alpha-repairs');
        $this->assertNotNull($access);
        $this->assertContains($fixtures->branch('alpha_main')->id, $access->branchIds()->all());

        $this->assertSame(2, AuditEvent::query()
            ->where('action', 'staff.grant.updated')
            ->count());
    }

    public function test_membership_deactivation_and_reactivation_change_staff_access(): void
    {
        $fixtures = TenantFixtures::create();
        $desk = $fixtures->user('alpha_main_desk');
        $owner = $fixtures->user('alpha_owner');
        $membership = $fixtures->membership('alpha_main_desk');
        $resolver = app(ShopAccessResolver::class);

        app(StaffManager::class)->setMembershipEnabled($membership, false, $owner);

        $this->assertNull($resolver->resolve($desk, 'alpha-repairs'));

        app(StaffManager::class)->setMembershipEnabled($membership->fresh(), true, $owner);

        $this->assertNotNull($resolver->resolve($desk, 'alpha-repairs'));
    }

    public function test_cross_shop_grants_fail_in_services_and_database(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $membership = $fixtures->membership('alpha_main_desk');
        $betaBranch = $fixtures->branch('beta_main');

        try {
            app(StaffManager::class)->syncGrants($membership, [$betaBranch->id], $owner);
            $this->fail('Expected the cross-shop branch grant to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('branch_ids', $exception->errors());
        }

        try {
            app(StaffManager::class)->inviteFrontDesk(
                shop: $alpha,
                email: 'cross.shop@example.test',
                branchIds: [$betaBranch->id],
                actor: $owner,
            );
            $this->fail('Expected the cross-shop invitation branch to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('branch_ids', $exception->errors());
        }

        $invitation = ShopInvitation::query()->create([
            'shop_id' => $alpha->id,
            'role' => MembershipRole::Owner,
            'email' => 'database-cross-shop@example.test',
            'token_digest' => hash('sha256', 'synthetic-token'),
            'expires_at' => now()->addHour(),
        ]);

        try {
            DB::transaction(fn () => ShopInvitationBranch::query()->create([
                'shop_id' => $alpha->id,
                'invitation_id' => $invitation->id,
                'branch_id' => $betaBranch->id,
            ]));
            $this->fail('Expected the database composite key to reject the cross-shop branch.');
        } catch (QueryException $exception) {
            $this->assertSame('23503', (string) $exception->getCode());
        }

        try {
            DB::transaction(fn () => MembershipBranchGrant::query()->create([
                'shop_id' => $alpha->id,
                'membership_id' => $membership->id,
                'branch_id' => $betaBranch->id,
                'enabled' => true,
            ]));
            $this->fail('Expected the database composite key to reject the cross-shop grant.');
        } catch (QueryException $exception) {
            $this->assertSame('23503', (string) $exception->getCode());
        }
    }

    public function test_last_active_owner_cannot_be_deactivated(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $membership = $fixtures->membership('alpha_owner');

        try {
            app(StaffManager::class)->setMembershipEnabled($membership, false, $owner);
            $this->fail('Expected the last active owner to be protected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('membership', $exception->errors());
        }

        $this->assertTrue($membership->fresh()->enabled);

        $secondOwner = User::factory()->create(['email' => 'second.owner@example.test']);
        $secondMembership = ShopMembership::factory()->owner()->create([
            'shop_id' => $alpha->id,
            'user_id' => $secondOwner->id,
        ]);

        app(StaffManager::class)->setMembershipEnabled($membership->fresh(), false, $secondOwner);

        $this->assertFalse($membership->fresh()->enabled);
        $this->assertTrue($secondMembership->fresh()->enabled);
    }

    public function test_invitation_rejects_a_branch_deactivated_before_redemption(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $alphaMain = $fixtures->branch('alpha_main');

        $issued = app(StaffManager::class)->inviteFrontDesk(
            shop: $alpha,
            email: 'deactivated.branch@example.test',
            branchIds: [$alphaMain->id],
            actor: $owner,
        );

        app(TenantContext::class)->run($alpha->id, function () use ($alphaMain): void {
            Branch::query()->whereKey($alphaMain->id)->update(['active' => false]);
        });

        $this->from($issued->url())
            ->post(route('invite.redeem', ['token' => $issued->token]), [
                'name' => 'Deactivated Branch',
                'password' => 'invitation-password-123',
                'password_confirmation' => 'invitation-password-123',
            ])
            ->assertRedirect($issued->url())
            ->assertSessionHasErrors('branch_ids');

        $this->assertNull($issued->invitation->fresh()->used_at);
        $this->assertDatabaseMissing('users', ['email' => 'deactivated.branch@example.test']);
    }

    public function test_owner_panel_staff_pages_and_invite_action_work(): void
    {
        $fixtures = TenantFixtures::create();
        $alpha = $fixtures->shop('alpha');
        $owner = $fixtures->user('alpha_owner');
        $alphaMain = $fixtures->branch('alpha_main');
        $desk = $fixtures->user('alpha_main_desk');

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/shop-memberships')
            ->assertOk();

        $this->actingAs($owner)
            ->get('/shop/alpha-repairs/invite-staff')
            ->assertOk();

        $this->actingAs($desk)
            ->get('/shop/alpha-repairs/shop-memberships')
            ->assertForbidden();

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('shop'));
        Filament::setTenant($alpha);

        $component = Livewire::test(InviteStaff::class)
            ->fillForm([
                'email' => 'livewire.desk@example.test',
                'branch_ids' => [$alphaMain->id],
            ])
            ->call('issue')
            ->assertHasNoFormErrors();

        $url = $component->get('invitationUrl');

        $this->assertIsString($url);
        $this->assertStringContainsString('/invite/', $url);

        $invitation = ShopInvitation::query()->where('email', 'livewire.desk@example.test')->sole();

        $this->assertDatabaseHas('shop_invitation_branches', [
            'shop_id' => $alpha->id,
            'invitation_id' => $invitation->id,
            'branch_id' => $alphaMain->id,
        ]);
    }
}
