<?php

namespace App\Invitations;

use App\Audit\AuditLogger;
use App\Enums\MembershipRole;
use App\Models\Shop;
use App\Models\ShopInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class InvitationIssuer
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function issue(
        Shop $shop,
        MembershipRole $role,
        string $email,
        ?User $creator = null,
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

        $token = InvitationTokens::generate();

        $invitation = DB::transaction(function () use ($shop, $role, $email, $creator, $token): ShopInvitation {
            $invitation = ShopInvitation::create([
                'shop_id' => $shop->id,
                'role' => $role,
                'email' => $email,
                'token_digest' => InvitationTokens::digest($token),
                'expires_at' => now()->addHours(48),
                'created_by_user_id' => $creator?->id,
            ]);

            $this->auditLogger->record(
                action: 'invitation.issued',
                shop: $shop,
                actor: $creator,
                targetType: 'invitation',
                targetId: $invitation->id,
                changedFields: ['role', 'email', 'expires_at'],
                summary: 'Issued a shop invitation.',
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
