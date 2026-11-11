<?php

namespace App\Tracking;

use App\Audit\AuditLogger;
use App\Models\Repair;
use App\Models\RepairTrackingToken;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Crypt;
use LogicException;

final class TrackingTokenIssuer
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
        private readonly TrackingLinks $links,
    ) {}

    public function issue(Repair $repair, ?User $actor = null): IssuedTrackingToken
    {
        return $this->tenantContext->run($repair->shop_id, function () use ($repair, $actor): IssuedTrackingToken {
            $current = RepairTrackingToken::query()
                ->where('shop_id', $repair->shop_id)
                ->where('repair_id', $repair->id)
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->exists();

            if ($current) {
                throw new LogicException('The repair already has a current tracking token.');
            }

            $token = TrackingTokens::generate();

            $model = RepairTrackingToken::create([
                'shop_id' => $repair->shop_id,
                'branch_id' => $repair->branch_id,
                'repair_id' => $repair->id,
                'token_digest' => TrackingTokens::digest($token),
                'token_ciphertext' => Crypt::encryptString($token),
            ]);

            $this->auditLogger->record(
                action: 'tracking.token.issued',
                shop: $repair->shop,
                branch: $repair->branch,
                actor: $actor,
                targetType: 'repair',
                targetId: $repair->id,
                changedFields: ['tracking_token'],
                summary: 'Issued a tracking token.',
            );

            return new IssuedTrackingToken($model, $token);
        });
    }

    public function currentUrl(Repair $repair): ?string
    {
        return $this->tenantContext->run($repair->shop_id, function () use ($repair): ?string {
            $current = RepairTrackingToken::query()
                ->where('shop_id', $repair->shop_id)
                ->where('repair_id', $repair->id)
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->first();

            if (! $current) {
                return null;
            }

            return $this->links->url($repair->shop, $this->reveal($current));
        });
    }

    public function reveal(RepairTrackingToken $token): string
    {
        return Crypt::decryptString($token->token_ciphertext);
    }
}
