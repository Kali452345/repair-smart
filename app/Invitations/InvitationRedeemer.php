<?php

namespace App\Invitations;

use App\Audit\AuditLogger;
use App\Enums\MembershipRole;
use App\Models\Branch;
use App\Models\MembershipBranchGrant;
use App\Models\ShopInvitation;
use App\Models\ShopMembership;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

final class InvitationRedeemer
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly TenantContext $tenantContext,
    ) {}

    public function redeem(
        string $token,
        ?User $authenticatedUser,
        ?string $name = null,
        ?string $password = null,
        ?string $passwordConfirmation = null,
    ): RedeemedInvitation {
        return DB::transaction(function () use (
            $token,
            $authenticatedUser,
            $name,
            $password,
            $passwordConfirmation,
        ): RedeemedInvitation {
            $invitation = ShopInvitation::query()
                ->where('token_digest', InvitationTokens::digest($token))
                ->lockForUpdate()
                ->first();

            if (! $invitation || ! $invitation->isActive()) {
                throw (new ModelNotFoundException)->setModel(ShopInvitation::class);
            }

            $shop = $invitation->shop()->lockForUpdate()->first();

            if (! $shop || ! $shop->enabled) {
                throw (new ModelNotFoundException)->setModel(ShopInvitation::class);
            }

            if ($authenticatedUser
                && (! $authenticatedUser->enabled
                    || strcasecmp($authenticatedUser->email, $invitation->email) !== 0)) {
                throw new AuthorizationException(
                    'Sign in with the invited email address to accept this invitation.',
                );
            }

            $user = User::query()->where('email', $invitation->email)->first();
            $createdUser = false;

            if ($user) {
                if (! $authenticatedUser
                    || $authenticatedUser->id !== $user->id
                    || ! $authenticatedUser->enabled) {
                    throw new AuthorizationException(
                        'Sign in with the invited email address to accept this invitation.',
                    );
                }
            } else {
                $validated = Validator::make(
                    [
                        'name' => $name,
                        'password' => $password,
                        'password_confirmation' => $passwordConfirmation,
                    ],
                    [
                        'name' => ['required', 'string', 'max:255'],
                        'password' => ['required', 'string', Password::min(12), 'confirmed'],
                    ],
                )->validate();

                try {
                    $user = new User;
                    $user->name = trim($validated['name']);
                    $user->email = $invitation->email;
                    $user->password = $validated['password'];
                    $user->email_verified_at = now();
                    $user->enabled = true;
                    $user->save();
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages([
                        'email' => 'An account with this email already exists. Sign in to accept.',
                    ]);
                }

                $createdUser = true;
            }

            $existingMembership = ShopMembership::where('shop_id', $shop->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($existingMembership?->role === MembershipRole::Owner && $invitation->role !== MembershipRole::Owner) {
                throw ValidationException::withMessages(['email' => 'A staff invitation cannot change an existing shop owner into a staff role.']);
            }

            $membership = ShopMembership::updateOrCreate(
                [
                    'shop_id' => $invitation->shop_id,
                    'user_id' => $user->id,
                ],
                [
                    'role' => $invitation->role,
                    'enabled' => true,
                ],
            );

            $branchIds = $invitation->branches()->pluck('branch_id')->all();

            if ($branchIds !== []) {
                $activeBranchIds = $this->tenantContext->run(
                    $shop->id,
                    fn () => Branch::query()
                        ->whereIn('id', $branchIds)
                        ->where('active', true)
                        ->pluck('id')
                        ->all(),
                );

                if (count($activeBranchIds) !== count($branchIds)) {
                    throw ValidationException::withMessages([
                        'branch_ids' => 'One or more invited branches are no longer active. Ask the owner for a new invitation.',
                    ]);
                }

                foreach ($activeBranchIds as $branchId) {
                    MembershipBranchGrant::updateOrCreate(
                        [
                            'shop_id' => $shop->id,
                            'membership_id' => $membership->id,
                            'branch_id' => $branchId,
                        ],
                        ['enabled' => true],
                    );
                }
            } elseif ($invitation->role->usesBranchGrants()) {
                throw ValidationException::withMessages([
                    'branch_ids' => 'This staff invitation has no branch grants.',
                ]);
            }

            $invitation->forceFill([
                'used_at' => now(),
                'accepted_by_user_id' => $user->id,
            ])->save();

            $changedFields = ['used_at', 'accepted_by_user_id', 'membership'];

            if ($branchIds !== []) {
                $changedFields[] = 'membership_grants';
            }

            $this->auditLogger->record(
                action: 'invitation.redeemed',
                shop: $shop,
                actor: $user,
                targetType: 'invitation',
                targetId: $invitation->id,
                changedFields: $changedFields,
                summary: 'Redeemed a shop invitation.',
            );

            return new RedeemedInvitation(
                shop: $shop->refresh(),
                user: $user,
                membership: $membership,
                invitation: $invitation,
                createdUser: $createdUser,
            );
        });
    }
}
