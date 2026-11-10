<?php

namespace Tests\Support;

use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\RepairStatus;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\ShopSettings;
use App\Models\User;
use App\Shops\DefaultRepairStatuses;
use App\Tenancy\TenantContext;
use Illuminate\Support\Str;

final class TenantFixtures
{
    public static function create(): TenantFixtureSet
    {
        $password = Str::password(24);

        $alpha = Shop::factory()->create([
            'slug' => 'alpha-repairs',
            'name' => 'Alpha Repairs',
        ]);
        $beta = Shop::factory()->create([
            'slug' => 'beta-repairs',
            'name' => 'Beta Repairs',
        ]);

        $context = app(TenantContext::class);

        $alphaMain = $context->run($alpha->id, fn () => Branch::factory()->create([
            'shop_id' => $alpha->id,
            'name' => 'Alpha Main',
        ]));
        $alphaAnnex = $context->run($alpha->id, fn () => Branch::factory()->create([
            'shop_id' => $alpha->id,
            'name' => 'Alpha Annex',
        ]));
        $alphaInactive = $context->run($alpha->id, fn () => Branch::factory()->create([
            'shop_id' => $alpha->id,
            'name' => 'Alpha Archived',
            'active' => false,
        ]));
        $betaMain = $context->run($beta->id, fn () => Branch::factory()->create([
            'shop_id' => $beta->id,
            'name' => 'Beta Main',
        ]));

        self::seedShopConfiguration($alpha, '#0F766E', true);
        self::seedShopConfiguration($beta, '#B45309', false);

        $users = [
            'platform_admin' => User::factory()->create([
                'name' => 'Platform Admin',
                'email' => 'platform.admin@example.test',
                'password' => $password,
                'is_platform_admin' => true,
            ]),
            'alpha_owner' => User::factory()->create([
                'name' => 'Alpha Owner',
                'email' => 'alpha.owner@example.test',
                'password' => $password,
            ]),
            'beta_owner' => User::factory()->create([
                'name' => 'Beta Owner',
                'email' => 'beta.owner@example.test',
                'password' => $password,
            ]),
            'alpha_main_desk' => User::factory()->create([
                'name' => 'Alpha Main Desk',
                'email' => 'alpha.main.desk@example.test',
                'password' => $password,
            ]),
            'multi_shop_desk' => User::factory()->create([
                'name' => 'Multi-Shop Desk',
                'email' => 'multi.shop.desk@example.test',
                'password' => $password,
            ]),
            'alpha_disabled_desk' => User::factory()->create([
                'name' => 'Disabled Alpha Desk',
                'email' => 'alpha.disabled.desk@example.test',
                'password' => $password,
            ]),
            'alpha_disabled_grant_desk' => User::factory()->create([
                'name' => 'Disabled Grant Desk',
                'email' => 'alpha.disabled.grant@example.test',
                'password' => $password,
            ]),
            'alpha_inactive_branch_desk' => User::factory()->create([
                'name' => 'Inactive Branch Desk',
                'email' => 'alpha.inactive.branch@example.test',
                'password' => $password,
            ]),
        ];

        $memberships = [
            'alpha_owner' => ShopMembership::factory()->owner()->create([
                'shop_id' => $alpha->id,
                'user_id' => $users['alpha_owner']->id,
            ]),
            'beta_owner' => ShopMembership::factory()->owner()->create([
                'shop_id' => $beta->id,
                'user_id' => $users['beta_owner']->id,
            ]),
            'alpha_main_desk' => ShopMembership::factory()->create([
                'shop_id' => $alpha->id,
                'user_id' => $users['alpha_main_desk']->id,
                'role' => MembershipRole::FrontDesk,
            ]),
            'multi_shop_alpha' => ShopMembership::factory()->create([
                'shop_id' => $alpha->id,
                'user_id' => $users['multi_shop_desk']->id,
                'role' => MembershipRole::FrontDesk,
            ]),
            'multi_shop_beta' => ShopMembership::factory()->create([
                'shop_id' => $beta->id,
                'user_id' => $users['multi_shop_desk']->id,
                'role' => MembershipRole::FrontDesk,
            ]),
            'alpha_disabled_desk' => ShopMembership::factory()->create([
                'shop_id' => $alpha->id,
                'user_id' => $users['alpha_disabled_desk']->id,
                'role' => MembershipRole::FrontDesk,
                'enabled' => false,
            ]),
            'alpha_disabled_grant_desk' => ShopMembership::factory()->create([
                'shop_id' => $alpha->id,
                'user_id' => $users['alpha_disabled_grant_desk']->id,
                'role' => MembershipRole::FrontDesk,
            ]),
            'alpha_inactive_branch_desk' => ShopMembership::factory()->create([
                'shop_id' => $alpha->id,
                'user_id' => $users['alpha_inactive_branch_desk']->id,
                'role' => MembershipRole::FrontDesk,
            ]),
        ];

        $grants = [
            'alpha_main_desk' => MembershipBranchGrant::create([
                'shop_id' => $alpha->id,
                'membership_id' => $memberships['alpha_main_desk']->id,
                'branch_id' => $alphaMain->id,
                'enabled' => true,
            ]),
            'multi_shop_alpha' => MembershipBranchGrant::create([
                'shop_id' => $alpha->id,
                'membership_id' => $memberships['multi_shop_alpha']->id,
                'branch_id' => $alphaMain->id,
                'enabled' => true,
            ]),
            'multi_shop_beta' => MembershipBranchGrant::create([
                'shop_id' => $beta->id,
                'membership_id' => $memberships['multi_shop_beta']->id,
                'branch_id' => $betaMain->id,
                'enabled' => true,
            ]),
            'alpha_disabled_desk' => MembershipBranchGrant::create([
                'shop_id' => $alpha->id,
                'membership_id' => $memberships['alpha_disabled_desk']->id,
                'branch_id' => $alphaMain->id,
                'enabled' => true,
            ]),
            'alpha_disabled_grant' => MembershipBranchGrant::create([
                'shop_id' => $alpha->id,
                'membership_id' => $memberships['alpha_disabled_grant_desk']->id,
                'branch_id' => $alphaAnnex->id,
                'enabled' => false,
            ]),
            'alpha_inactive_branch' => MembershipBranchGrant::create([
                'shop_id' => $alpha->id,
                'membership_id' => $memberships['alpha_inactive_branch_desk']->id,
                'branch_id' => $alphaInactive->id,
                'enabled' => true,
            ]),
        ];

        return new TenantFixtureSet(
            password: $password,
            shops: ['alpha' => $alpha, 'beta' => $beta],
            branches: [
                'alpha_main' => $alphaMain,
                'alpha_annex' => $alphaAnnex,
                'alpha_inactive' => $alphaInactive,
                'beta_main' => $betaMain,
            ],
            users: $users,
            memberships: $memberships,
            grants: $grants,
        );
    }

    private static function seedShopConfiguration(Shop $shop, string $brandColor, bool $collectionSmsEnabled): void
    {
        app(TenantContext::class)->run($shop->id, function () use ($shop, $brandColor, $collectionSmsEnabled): void {
            ShopSettings::create([
                'shop_id' => $shop->id,
                'brand_color' => $brandColor,
                'collection_sms_enabled' => $collectionSmsEnabled,
                'revision' => 1,
            ]);

            foreach (DefaultRepairStatuses::STATUSES as $status) {
                RepairStatus::create([
                    'shop_id' => $shop->id,
                    ...$status,
                ]);
            }
        });
    }
}
