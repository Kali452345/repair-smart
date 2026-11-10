<?php

namespace App\Invitations;

use App\Audit\AuditLogger;
use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\ShopInvitation;
use App\Models\ShopInvitationBranch;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class InvitationIssuer
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly TenantContext $tenantContext,
    ) {}

    public function issue(
        Shop $shop,
        MembershipRole $role,
        string $email,
        ?User $creator = null,
        array $branchIds = [],
    ): IssuedInvitation {
        if (! $shop->enabled) {
            throw ValidationException::withMessages([
                'shop' => 'The shop is not active.',
            ]);
        }

        $email = Str::lower(trim($email));

        Validator::make(
            ['email' => $email],
            ['email' => ['required', 'email:rfc', 'max:255']],
        )->validate();

        $branchIds = array_values(array_unique(array_filter(
            $branchIds,
            fn (mixed $branchId): bool => is_string($branchId),
        )));

        if ($role === MembershipRole::Owner && $branchIds !== []) {
            throw ValidationException::withMessages([
                'branch_ids' => 'Owner invitations do not take branch grants.',
            ]);
        }

        if ($role === MembershipRole::FrontDesk && $branchIds === []) {
            throw ValidationException::withMessages([
                'branch_ids' => 'Select at least one active branch for front-desk access.',
            ]);
        }

        if ($branchIds !== []) {
            $validBranchIds = $this->tenantContext->run(
                $shop->id,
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
        }

        $token = InvitationTokens::generate();

        $invitation = DB::transaction(function () use ($shop, $role, $email, $creator, $token, $branchIds): ShopInvitation {
            $invitation = ShopInvitation::create([
                'shop_id' => $shop->id,
                'role' => $role,
                'email' => $email,
                'token_digest' => InvitationTokens::digest($token),
                'expires_at' => now()->addHours(48),
                'created_by_user_id' => $creator?->id,
            ]);

            foreach ($branchIds as $branchId) {
                ShopInvitationBranch::create([
                    'shop_id' => $shop->id,
                    'invitation_id' => $invitation->id,
                    'branch_id' => $branchId,
                ]);
            }

            $changedFields = ['role', 'email', 'expires_at'];

            if ($branchIds !== []) {
                $changedFields[] = 'branch_grants';
            }

            $this->auditLogger->record(
                action: 'invitation.issued',
                shop: $shop,
                actor: $creator,
                targetType: 'invitation',
                targetId: $invitation->id,
                changedFields: $changedFields,
                summary: $role === MembershipRole::Owner
                    ? 'Issued a shop owner invitation.'
                    : 'Issued a front-desk invitation.',
            );

            return $invitation;
        });

        return new IssuedInvitation($invitation, $token);
    }

    public function revoke(ShopInvitation $invitation, ?User $actor = null): ShopInvitation
    {
        return DB::transaction(function () use ($invitation, $actor): ShopInvitation {
            if ($invitation->used_at !== null || $invitation->revoked_at !== null) {
                return $invitation;
            }

            $invitation->revoked_at = now();
            $invitation->save();

            $this->auditLogger->record(
                action: 'invitation.revoked',
                shop: $invitation->shop,
                actor: $actor,
                targetType: 'invitation',
                targetId: $invitation->id,
                changedFields: ['revoked_at'],
                summary: 'Revoked a shop invitation.',
            );

            return $invitation;
        });
    }
}
