<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Invitations\InvitationRedeemer;
use App\Models\Device;
use App\Models\MembershipBranchGrant;
use App\Models\Repair;
use App\Models\ShopMembership;
use App\Models\User;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Shops\StaffManager;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\TenantFixtures;
use Tests\Support\TenantFixtureSet;
use Tests\TestCase;

class TechnicianHandoffTest extends TestCase
{
    use DatabaseTransactions;

    private function technician(TenantFixtureSet $f): User
    {
        $user = User::factory()->create(['name' => 'Test Technician']);
        $membership = ShopMembership::create(['shop_id' => $f->shop('alpha')->id, 'user_id' => $user->id, 'role' => MembershipRole::Technician, 'enabled' => true]);
        MembershipBranchGrant::create(['shop_id' => $f->shop('alpha')->id, 'membership_id' => $membership->id, 'branch_id' => $f->branch('alpha_main')->id, 'enabled' => true]);

        return $user;
    }

    private function repair(TenantFixtureSet $f, string $branch = 'alpha_main'): Repair
    {
        $intake = app(IntakeValidator::class)->validate($f->shop('alpha'), $f->branch($branch), [
            'customer' => ['name' => 'Private Handoff Customer', 'phone' => '0240000001'],
            'device' => ['device_type' => 'phone', 'make' => 'TECNO', 'model' => 'CAMON 17', 'model_code' => 'CG6j'],
            'complaint' => 'Private fault text', 'condition_note' => 'Private condition text', 'sms_opt_in' => false,
        ], $f->user('alpha_owner'));

        return app(CreateRepair::class)->handle($intake, $f->user('alpha_owner'))->repair;
    }

    private function base(TenantFixtureSet $f, string $branch = 'alpha_main'): string
    {
        return '/api/counter/v1/shops/alpha-repairs/branches/'.$f->branch($branch)->id;
    }

    private function payload(?string $code = 'CG6j'): array
    {
        return ['op_id' => (string) Str::uuid7(), 'type' => 'intake', 'repair_id' => (string) Str::uuid7(), 'expected_version' => null, 'data' => [
            'customer' => ['name' => 'Private New Customer', 'phone' => null],
            'device' => ['type' => 'phone', 'brand' => 'TECNO', 'model' => 'CAMON 17', 'lock_state' => 'locked'] + ($code === null ? [] : ['model_code' => $code]),
            'complaint' => 'No power', 'sms_opt_in' => false,
        ]];
    }

    public function test_technician_has_only_granted_branch_repair_access_and_can_update_status(): void
    {
        $f = TenantFixtures::create();
        $main = $this->repair($f);
        $annex = $this->repair($f, 'alpha_annex');
        $tech = $this->technician($f);
        $this->actingAs($tech)->withHeader('Origin', config('app.url'));

        $this->getJson('/api/counter/v1/session')->assertOk()->assertJsonPath('shops.0.role', 'technician')->assertJsonCount(1, 'shops.0.branches')->assertJsonPath('shops.0.branches.0.id', $f->branch('alpha_main')->id);
        $this->getJson($this->base($f).'/repairs/'.$main->id)->assertOk()
            ->assertJsonPath('repair.customer', null)->assertJsonPath('repair.sms_opt_in', null)
            ->assertJsonPath('repair.device.model_code', 'CG6j')->assertJsonPath('repair.complaint', 'Private fault text')
            ->assertDontSee('Private Handoff Customer')->assertDontSee('+233240000001');
        $this->getJson($this->base($f).'/lookup?mode=repair&q=RS-000001')->assertOk()->assertJsonCount(1, 'results')
            ->assertJsonMissingPath('results.0.customer')->assertJsonMissingPath('results.0.customer_id')->assertJsonMissingPath('results.0.device_id');
        $this->getJson($this->base($f).'/lookup?mode=customer&q=Private')->assertForbidden();
        $this->getJson($this->base($f).'/lookup?mode=repair&q=Private')->assertUnprocessable();
        $this->getJson($this->base($f, 'alpha_annex').'/repairs/'.$annex->id)->assertForbidden();
        $this->getJson($this->base($f).'/repairs/'.$main->id.'/tracking-link')->assertForbidden();
        $this->postJson($this->base($f).'/commands', $this->payload())->assertForbidden();
        $this->postJson($this->base($f).'/commands', ['op_id' => (string) Str::uuid7(), 'type' => 'set_status', 'repair_id' => $main->id, 'expected_version' => 1, 'data' => ['status' => 'diagnosing']])->assertOk()->assertJsonPath('version', 2);
        $this->get('/shop/alpha-repairs')->assertForbidden();
        $this->get('/platform')->assertForbidden();
        app(TenantContext::class)->run($f->shop('alpha')->id, fn () => $this->assertSame(2, Repair::count()));
    }

    public function test_device_labels_are_minimal_private_and_grant_checked_and_technician_unlock_is_reveal_only(): void
    {
        $f = TenantFixtures::create();
        $repair = $this->repair($f);
        $annex = $this->repair($f, 'alpha_annex');
        $tech = $this->technician($f);
        $unlock = $this->base($f).'/repairs/'.$repair->id.'/unlock';
        $value = ['kind' => 'pin', 'unlock_value' => '093751', 'customer_agreed' => true];
        $this->actingAs($f->user('alpha_owner'))->withHeader('Origin', config('app.url'))->putJson($unlock, $value)->assertOk();
        $this->actingAs($tech);
        $label = '/counter/shops/alpha-repairs/branches/'.$f->branch('alpha_main')->id.'/repairs/'.$repair->id.'/label';
        foreach (['58', '80', '50', 'a4'] as $format) {
            $response = $this->get($label.'?format='.$format)->assertOk()
                ->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('RS-000001')->assertSee('Alpha Main')->assertSee('CG6j')->assertSee('No printer?')
                ->assertDontSee('Private Handoff Customer')->assertDontSee('+233240000001')->assertDontSee('Private fault text')->assertDontSee('Private condition text')->assertDontSee('093751')->assertDontSee('/t/');
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
            $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        }
        $this->getJson($label.'?format=unknown')->assertUnprocessable();
        $this->postJson($unlock)->assertOk()->assertJsonPath('unlock_value', '093751');
        $this->putJson($unlock, $value)->assertForbidden();
        $this->deleteJson($unlock)->assertForbidden();
        $this->get(str_replace([$f->branch('alpha_main')->id, $repair->id], [$f->branch('alpha_annex')->id, $annex->id], $label))->assertForbidden();
        MembershipBranchGrant::where('membership_id', ShopMembership::where('user_id', $tech->id)->sole()->id)->update(['enabled' => false]);
        $this->get($label)->assertForbidden();
        $this->getJson('/api/counter/v1/session')->assertOk()->assertJsonCount(0, 'shops');
        $this->actingAs($f->user('beta_owner'))->get($label)->assertForbidden();
    }

    public function test_manufacturer_model_code_is_optional_persists_and_replays_without_changing_legacy_commands(): void
    {
        $f = TenantFixtures::create();
        $this->actingAs($f->user('alpha_owner'))->withHeader('Origin', config('app.url'));
        $payload = $this->payload(' CG6j ');
        $first = $this->postJson($this->base($f).'/commands', $payload)->assertOk();
        $this->assertSame($first->json(), $this->postJson($this->base($f).'/commands', $payload)->assertOk()->json());
        $this->getJson($this->base($f).'/repairs/'.$payload['repair_id'])->assertOk()->assertJsonPath('repair.device.model_code', 'CG6j');
        $legacy = $this->payload(null);
        $legacyFirst = $this->postJson($this->base($f).'/commands', $legacy)->assertOk();
        $this->assertSame($legacyFirst->json(), $this->postJson($this->base($f).'/commands', $legacy)->assertOk()->json());
        $this->getJson($this->base($f).'/repairs/'.$legacy['repair_id'])->assertOk()->assertJsonPath('repair.device.model_code', null);
        $this->postJson($this->base($f).'/commands', $this->payload(str_repeat('x', 65)))->assertUnprocessable();
        app(TenantContext::class)->run($f->shop('alpha')->id, fn () => $this->assertSame(2, Device::count()));
    }

    public function test_technician_invitation_grants_access_and_cannot_demote_a_shop_owner(): void
    {
        $f = TenantFixtures::create();
        $shop = $f->shop('alpha');
        $owner = $f->user('alpha_owner');
        $issued = app(StaffManager::class)->inviteTechnician($shop, 'new.technician@example.test', [$f->branch('alpha_main')->id], $owner);
        $accepted = app(InvitationRedeemer::class)->redeem($issued->token, null, 'New Technician', 'synthetic-password-123', 'synthetic-password-123');
        $user = User::where('email', 'new.technician@example.test')->sole();
        $access = app(ShopAccessResolver::class)->forShop($user, $shop);
        $this->assertSame(MembershipRole::Technician, $access->role());
        $this->assertSame([$f->branch('alpha_main')->id], $access->branchIds()->all());
        $this->assertFalse($access->canCreateRepairs());
        $ownerInvite = app(StaffManager::class)->inviteTechnician($shop, $owner->email, [$f->branch('alpha_main')->id], $owner);
        try {
            app(InvitationRedeemer::class)->redeem($ownerInvite->token, $owner);
            $this->fail('Staff invitations must not demote existing owners.');
        } catch (ValidationException) {
            $this->assertSame(MembershipRole::Owner, app(ShopAccessResolver::class)->forShop($owner, $shop)->role());
        }
    }
}
