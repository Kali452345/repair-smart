<?php

namespace App\Invitations;

use App\Audit\AuditLogger;
use App\Models\ShopInvitation;
use App\Models\ShopMembership;
use App\Models\User;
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

            $shop = $invitation->shop;

            if (! $shop || ! $shop->enabled) {
                throw (new ModelNotFoundException)->setModel(ShopInvitation::class);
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

            $invitation->forceFill([
                'used_at' => now(),
                'accepted_by_user_id' => $user->id,
            ])->save();

            $this->auditLogger->record(
                action: 'invitation.redeemed',
                shop: $shop,
                actor: $user,
                targetType: 'invitation',
                targetId: $invitation->id,
                changedFields: ['used_at', 'accepted_by_user_id', 'membership'],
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
