<?php

namespace App\Shops;

use App\Audit\AuditLogger;
use App\Enums\MembershipRole;
use App\Invitations\InvitationIssuer;
use App\Invitations\IssuedInvitation;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\Shop;
use App\Models\ShopMembership;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StaffManager
{
    public function __construct(
        private readonly InvitationIssuer $invitationIssuer,
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<int, string>  $branchIds
     */
    public function inviteFrontDesk(
        Shop $shop,
        string $email,
        array $branchIds,
        ?User $actor = null,
    ): IssuedInvitation {
        return $this->invitationIssuer->issue(
            shop: $shop,
            role: MembershipRole::FrontDesk,
            email: $email,
            creator: $actor,
            branchIds: $branchIds,
        );
    }

    public function inviteTechnician(Shop $shop, string $email, array $branchIds, ?User $actor = null): IssuedInvitation
    {
        return $this->invitationIssuer->issue(
            shop: $shop,
            role: MembershipRole::Technician,
            email: $email,
            creator: $actor,
            branchIds: $branchIds,
        );
    }

    /**
     * @param  array<int, string>  $branchIds
     */
    public function syncGrants(
        ShopMembership $membership,
        array $branchIds,
        ?User $actor = null,
    ): ShopMembership {
        if (! $membership->role->usesBranchGrants()) {
            throw ValidationException::withMessages([
                'membership' => 'Only branch staff memberships use branch grants.',
            ]);
        }

        $branchIds = array_values(array_unique(array_filter(
            $branchIds,
            fn (mixed $branchId): bool => is_string($branchId),
        )));

        $validBranchIds = $branchIds === []
            ? []
            : $this->tenantContext->run(
                $membership->shop_id,
                fn () => Branch::query()
                    ->whereIn('id', $branchIds)
                    ->where('active', true)
                    ->pluck('id')
                    ->all(),
            );

        if (count($validBranchIds) !== count($branchIds)) {
            throw ValidationException::withMessages([
                'branch_ids' => 'One or more selected branches are not active in this shop.',
            ]);
        }

        return DB::transaction(function () use ($membership, $validBranchIds, $actor): ShopMembership {
            $existing = MembershipBranchGrant::query()
                ->where('membership_id', $membership->id)
                ->get()
                ->keyBy('branch_id');

            foreach ($existing as $branchId => $grant) {
                $enabled = in_array($branchId, $validBranchIds, true);

                if ($grant->enabled !== $enabled) {
                    $grant->enabled = $enabled;
                    $grant->save();
                }
            }

            foreach ($validBranchIds as $branchId) {
                if ($existing->has($branchId)) {
                    continue;
                }

                MembershipBranchGrant::create([
                    'shop_id' => $membership->shop_id,
                    'membership_id' => $membership->id,
                    'branch_id' => $branchId,
                    'enabled' => true,
                ]);
            }

            $this->auditLogger->record(
                action: 'staff.grants.updated',
                shop: $membership->shop,
                actor: $actor,
                targetType: 'membership',
                targetId: $membership->id,
                changedFields: ['branch_grants'],
                summary: 'Updated staff branch grants.',
            );

            return $membership;
        });
    }

    public function setMembershipEnabled(
        ShopMembership $membership,
        bool $enabled,
        ?User $actor = null,
    ): ShopMembership {
        if ($membership->enabled === $enabled) {
            return $membership;
        }

        if (! $enabled && $membership->role === MembershipRole::Owner) {
            $activeOwners = ShopMembership::query()
                ->where('shop_id', $membership->shop_id)
                ->where('role', MembershipRole::Owner->value)
                ->where('enabled', true)
                ->count();

            if ($activeOwners <= 1) {
                throw ValidationException::withMessages([
                    'membership' => 'The last active owner cannot be deactivated.',
                ]);
            }
        }

        return DB::transaction(function () use ($membership, $enabled, $actor): ShopMembership {
            $membership->enabled = $enabled;
            $membership->save();

            $this->auditLogger->record(
                action: 'staff.membership.updated',
                shop: $membership->shop,
                actor: $actor,
                targetType: 'membership',
                targetId: $membership->id,
                changedFields: ['enabled'],
                summary: $enabled
                    ? 'Reactivated a staff membership.'
                    : 'Deactivated a staff membership.',
            );

            return $membership;
        });
    }

    public function setGrantEnabled(
        MembershipBranchGrant $grant,
        bool $enabled,
        ?User $actor = null,
    ): MembershipBranchGrant {
        if ($grant->enabled === $enabled) {
            return $grant;
        }

        if ($enabled) {
            $active = $this->tenantContext->run(
                $grant->shop_id,
                fn () => Branch::query()
                    ->whereKey($grant->branch_id)
                    ->where('active', true)
                    ->exists(),
            );

            if (! $active) {
                throw ValidationException::withMessages([
                    'grant' => 'The branch is not active in this shop.',
                ]);
            }
        }

        return DB::transaction(function () use ($grant, $enabled, $actor): MembershipBranchGrant {
            $grant->enabled = $enabled;
            $grant->save();

            $this->auditLogger->record(
                action: 'staff.grant.updated',
                shop: $grant->shop,
                actor: $actor,
                targetType: 'membership_branch_grant',
                targetId: $grant->id,
                changedFields: ['enabled'],
                summary: $enabled
                    ? 'Reactivated a branch grant.'
                    : 'Deactivated a branch grant.',
            );

            return $grant;
        });
    }
}
