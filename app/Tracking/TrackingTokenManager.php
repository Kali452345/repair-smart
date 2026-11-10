<?php

namespace App\Tracking;

use App\Audit\AuditLogger;
use App\Models\Repair;
use App\Models\RepairTrackingToken;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class TrackingTokenManager
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ShopAccessResolver $accessResolver,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function rotate(Repair $repair, User $actor): IssuedTrackingToken
    {
        return DB::transaction(function () use ($repair, $actor): IssuedTrackingToken {
            return $this->tenantContext->run($repair->shop_id, function () use ($repair, $actor): IssuedTrackingToken {
                $locked = $this->lockRepairForOwner($repair, $actor);

                $current = RepairTrackingToken::query()
                    ->where('shop_id', $locked->shop_id)
                    ->where('repair_id', $locked->id)
                    ->whereNull('rotated_at')
                    ->whereNull('revoked_at')
                    ->lockForUpdate()
                    ->first();

                if ($current) {
                    $current->rotated_at = now();
                    $current->save();
                }

                $token = TrackingTokens::generate();

                $model = RepairTrackingToken::create([
                    'shop_id' => $locked->shop_id,
                    'branch_id' => $locked->branch_id,
                    'repair_id' => $locked->id,
                    'token_digest' => TrackingTokens::digest($token),
                    'token_ciphertext' => Crypt::encryptString($token),
                ]);

                $this->auditLogger->record(
                    action: $current ? 'tracking.token.rotated' : 'tracking.token.issued',
                    shop: $locked->shop,
                    branch: $locked->branch,
                    actor: $actor,
                    targetType: 'repair',
                    targetId: $locked->id,
                    changedFields: $current ? ['token_digest', 'rotated_at'] : ['tracking_token'],
                    summary: $current ? 'Rotated a tracking token.' : 'Issued a tracking token.',
                );

                return new IssuedTrackingToken($model, $token);
            });
        });
    }

    public function revoke(Repair $repair, User $actor): bool
    {
        return DB::transaction(function () use ($repair, $actor): bool {
            return $this->tenantContext->run($repair->shop_id, function () use ($repair, $actor): bool {
                $locked = $this->lockRepairForOwner($repair, $actor);

                $current = RepairTrackingToken::query()
                    ->where('shop_id', $locked->shop_id)
                    ->where('repair_id', $locked->id)
                    ->whereNull('rotated_at')
                    ->whereNull('revoked_at')
                    ->lockForUpdate()
                    ->first();

                if (! $current) {
                    return false;
                }

                $current->revoked_at = now();
                $current->save();

                $this->auditLogger->record(
                    action: 'tracking.token.revoked',
                    shop: $locked->shop,
                    branch: $locked->branch,
                    actor: $actor,
                    targetType: 'repair',
                    targetId: $locked->id,
                    changedFields: ['revoked_at'],
                    summary: 'Revoked a tracking token.',
                );

                return true;
            });
        });
    }

    private function lockRepairForOwner(Repair $repair, User $actor): Repair
    {
        $locked = Repair::query()
            ->where('shop_id', $repair->shop_id)
            ->whereKey($repair->id)
            ->lockForUpdate()
            ->firstOrFail();

        $access = $this->accessResolver->forShop($actor, $locked->shop);

        if (! $access?->isOwner()) {
            throw new AuthorizationException('Only an owner can manage tracking links.');
        }

        return $locked;
    }
}
