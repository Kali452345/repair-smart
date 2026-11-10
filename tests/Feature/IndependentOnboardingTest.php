<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Invitations\InvitationIssuer;
use App\Models\Branch;
use App\Models\RepairStatus;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\ShopSettings;
use App\Models\User;
use App\Shops\BranchManager;
use App\Shops\BrandingManager;
use App\Shops\ShopProvisioner;
use App\Shops\StaffManager;
use App\Shops\WorkflowManager;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\Support\TenantFixtures;
use Tests\TestCase;

class IndependentOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_two_shops_are_provisioned_branded_and_owned_independently(): void
    {
        $data = $this->onboard();

        $this->assertSame('Onboard Alpha', $data['alpha']->fresh()->name);
        $this->assertSame('Onboard Beta', $data['beta']->fresh()->name);

        app(TenantContext::class)->run($data['alpha']->id, function () use ($data): void {
            $this->assertSame(2, Branch::query()->where('shop_id', $data['alpha']->id)->count());
            $this->assertSame(8, RepairStatus::query()->where('shop_id', $data['alpha']->id)->count());

            $settings = ShopSettings::query()->where('shop_id', $data['alpha']->id)->sole();
            $this->assertSame('#0F766E', $settings->brand_color);
            $this->assertSame(3, $settings->revision);

            $received = RepairStatus::query()
                ->where('shop_id', $data['alpha']->id)
                ->where('key', 'received')
                ->sole();
            $this->assertSame('Checked In', $received->staff_label);
        });

        app(TenantContext::class)->run($data['beta']->id, function () use ($data): void {
            $this->assertSame(1, Branch::query()->where('shop_id', $data['beta']->id)->count());
            $this->assertSame(8, RepairStatus::query()->where('shop_id', $data['beta']->id)->count());

            $settings = ShopSettings::query()->where('shop_id', $data['beta']->id)->sole();
            $this->assertSame('#B45309', $settings->brand_color);
            $this->assertSame(2, $settings->revision);

            $received = RepairStatus::query()
                ->where('shop_id', $data['beta']->id)
                ->where('key', 'received')
                ->sole();
            $this->assertSame('Received', $received->staff_label);
        });

        $this->assertTrue($data['alphaOwnerMembership']->enabled);
        $this->assertSame(MembershipRole::Owner, $data['alphaOwnerMembership']->role);
        $this->assertTrue($data['betaOwnerMembership']->enabled);
        $this->assertSame(MembershipRole::Owner, $data['betaOwnerMembership']->role);

        $staffAccess = app(ShopAccessResolver::class)->resolve($data['staff'], 'onboard-alpha');

        $this->assertNotNull($staffAccess);
        $this->assertSame([$data['alphaMain']->id], $staffAccess->branchIds()->all());
        $this->assertTrue(Gate::forUser($data['staff'])->allows('operate', $data['alphaMain']));
        $this->assertFalse(Gate::forUser($data['staff'])->allows('operate', $data['alphaAnnex']));
        $this->assertNull(app(ShopAccessResolver::class)->resolve($data['staff'], 'onboard-beta'));

        $alphaLogo = route('public.logo', [
            'shop' => $data['alpha']->slug,
            'digest' => $data['alphaSettings']->logo_digest,
        ]);

        $this->get($alphaLogo)->assertOk();
        $this->get(route('public.logo', [
            'shop' => $data['beta']->slug,
            'digest' => $data['alphaSettings']->logo_digest,
        ]))->assertNotFound();
    }

    public function test_alpha_owner_panel_is_scoped_to_alpha(): void
    {
        $data = $this->onboard();

        $this->actingAs($data['alphaOwner'])
            ->get('/shop/onboard-alpha')
            ->assertOk();

        $this->actingAs($data['alphaOwner'])
            ->get('/shop/onboard-beta')
            ->assertNotFound();

        $this->actingAs($data['alphaOwner'])
            ->get('/platform')
            ->assertForbidden();
    }

    public function test_beta_owner_panel_is_scoped_to_beta(): void
    {
        $data = $this->onboard();

        $this->actingAs($data['betaOwner'])
            ->get('/shop/onboard-beta')
            ->assertOk();

        $this->actingAs($data['betaOwner'])
            ->get('/shop/onboard-alpha')
            ->assertNotFound();
    }

    public function test_restricted_staff_and_platform_admin_cannot_open_owner_panels(): void
    {
        $data = $this->onboard();

        $this->actingAs($data['staff'])
            ->get('/shop/onboard-alpha')
            ->assertForbidden();

        $this->actingAs($data['platformAdmin'])
            ->get('/shop/onboard-alpha')
            ->assertForbidden();

        $this->actingAs($data['staff'])
            ->get('/account')
            ->assertOk()
            ->assertSee('No shop administration access is assigned to this account.');
    }

    /**
     * @return array<string, mixed>
     */
    private function onboard(): array
    {
        Storage::fake('public');
        Storage::fake('local');

        $fixtures = TenantFixtures::create();
        $platformAdmin = $fixtures->user('platform_admin');
        $provisioner = app(ShopProvisioner::class);

        $alpha = $provisioner->provision(
            name: 'Onboard Alpha',
            slug: 'onboard-alpha',
            branchName: 'Alpha Main',
            actor: $platformAdmin,
        );
        $beta = $provisioner->provision(
            name: 'Onboard Beta',
            slug: 'onboard-beta',
            branchName: 'Beta Main',
            actor: $platformAdmin,
        );

        $alphaOwner = $this->redeemOwner($alpha, 'alpha.owner.onboard@example.test', 'alpha-owner-password-123', $platformAdmin);
        $betaOwner = $this->redeemOwner($beta, 'beta.owner.onboard@example.test', 'beta-owner-password-123', $platformAdmin);

        $alphaMain = app(TenantContext::class)->run(
            $alpha->id,
            fn () => Branch::query()->where('shop_id', $alpha->id)->where('name', 'Alpha Main')->sole(),
        );
        $betaMain = app(TenantContext::class)->run(
            $beta->id,
            fn () => Branch::query()->where('shop_id', $beta->id)->where('name', 'Beta Main')->sole(),
        );

        $alphaAnnex = app(BranchManager::class)->create($alpha, 'Alpha Annex', $alphaOwner);

        app(BrandingManager::class)->update(
            shop: $alpha,
            name: 'Onboard Alpha',
            brandColor: '#0F766E',
            logo: UploadedFile::fake()->image('alpha.png', 500, 250),
            actor: $alphaOwner,
        );
        app(BrandingManager::class)->update(
            shop: $beta,
            name: 'Onboard Beta',
            brandColor: '#B45309',
            logo: UploadedFile::fake()->image('beta.png', 300, 200),
            actor: $betaOwner,
        );

        $alphaStatuses = $this->statusesFor($alpha->id);
        foreach ($alphaStatuses as &$status) {
            if ($status['key'] === 'received') {
                $status['staff_label'] = 'Checked In';
                $status['public_label'] = 'We have your device';
            }
        }
        unset($status);

        app(WorkflowManager::class)->update(
            shop: $alpha,
            collectionSmsEnabled: true,
            statuses: $alphaStatuses,
            actor: $alphaOwner,
        );

        $staffInvite = app(StaffManager::class)->inviteFrontDesk(
            shop: $alpha,
            email: 'desk.onboard@example.test',
            branchIds: [$alphaMain->id],
            actor: $alphaOwner,
        );

        $this->post(route('invite.redeem', ['token' => $staffInvite->token]), [
            'name' => 'Onboard Desk',
            'password' => 'onboard-desk-password-123',
            'password_confirmation' => 'onboard-desk-password-123',
        ])->assertRedirect('/login');

        $staff = User::query()->where('email', 'desk.onboard@example.test')->sole();

        $alphaSettings = app(TenantContext::class)->run(
            $alpha->id,
            fn () => ShopSettings::query()->where('shop_id', $alpha->id)->sole(),
        );

        return [
            'alpha' => $alpha,
            'beta' => $beta,
            'alphaOwner' => $alphaOwner,
            'betaOwner' => $betaOwner,
            'alphaOwnerMembership' => ShopMembership::query()
                ->where('shop_id', $alpha->id)
                ->where('user_id', $alphaOwner->id)
                ->sole(),
            'betaOwnerMembership' => ShopMembership::query()
                ->where('shop_id', $beta->id)
                ->where('user_id', $betaOwner->id)
                ->sole(),
            'alphaMain' => $alphaMain,
            'alphaAnnex' => $alphaAnnex,
            'betaMain' => $betaMain,
            'alphaSettings' => $alphaSettings,
            'staff' => $staff,
            'platformAdmin' => $platformAdmin,
        ];
    }

    private function redeemOwner(Shop $shop, string $email, string $password, User $actor): User
    {
        $issued = app(InvitationIssuer::class)->issue(
            shop: $shop,
            role: MembershipRole::Owner,
            email: $email,
            creator: $actor,
        );

        $this->post(route('invite.redeem', ['token' => $issued->token]), [
            'name' => 'Onboard Owner',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirect('/login');

        return User::query()->where('email', $email)->sole();
    }

    /**
     * @return array<int, array{key: string, staff_label: string, public_label: string}>
     */
    private function statusesFor(string $shopId): array
    {
        return app(TenantContext::class)->run($shopId, fn () => RepairStatus::query()
            ->where('shop_id', $shopId)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (RepairStatus $status): array => [
                'key' => $status->key,
                'staff_label' => $status->staff_label,
                'public_label' => $status->public_label,
            ])
            ->all());
    }
}
