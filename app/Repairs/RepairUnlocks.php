<?php

namespace App\Repairs;

use App\Audit\AuditLogger;
use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairUnlock;
use App\Models\Shop;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Validation\ValidationException;

final class RepairUnlocks
{
    public function __construct(private TenantContext $tenancy, private ShopAccessResolver $access, private AuditLogger $audit) {}

    public function handle(User $actor, Shop $shop, string $branchId, string $repairId, string $operation, array $input = []): array
    {
        return $this->tenancy->run($shop->id, function () use ($actor, $shop, $branchId, $repairId, $operation, $input): array {
            $branch = Branch::where('shop_id', $shop->id)->whereKey($branchId)->where('active', true)->lockForUpdate()->firstOrFail();
            $access = $this->access->forShop($actor, $shop);
            abort_unless($actor->enabled && $shop->enabled && $access?->canAccessBranch($branch), 403);
            abort_if($operation !== 'reveal' && $access->isTechnician(), 403, 'Your role can reveal agreed unlock details but cannot edit them.');
            $repair = Repair::where('shop_id', $shop->id)->where('branch_id', $branchId)->whereKey($repairId)->lockForUpdate()->firstOrFail();
            $unlock = RepairUnlock::where('shop_id', $shop->id)->whereKey($repairId)->first();
            if ($operation === 'save') {
                if ($repair->status_key === 'collected') {
                    throw ValidationException::withMessages(['unlock' => 'Collected repairs cannot retain unlock details.']);
                }
                $this->validateValue($input['kind'], $input['unlock_value']);
                $unlock = RepairUnlock::updateOrCreate(['repair_id' => $repairId, 'shop_id' => $shop->id], [
                    'kind' => $input['kind'], 'unlock_value' => $input['unlock_value'],
                    'consented_by_user_id' => $actor->id, 'expires_at' => now()->addDays(30),
                ]);
            } elseif ($operation === 'reveal') {
                abort_unless($unlock && $unlock->expires_at->isFuture() && $repair->status_key !== 'collected', 404);
            } elseif ($operation === 'clear') {
                $unlock?->delete();
            } else {
                abort(404);
            }
            $this->audit->record(action: 'repair.unlock_'.$operation, shop: $shop, branch: $branch, actor: $actor,
                targetType: 'repair', targetId: $repairId, summary: 'Performed an authorized repair unlock action.');

            return $operation === 'reveal'
                ? ['kind' => $unlock->kind, 'unlock_value' => $unlock->unlock_value]
                : ['saved' => $operation === 'save', 'expires_at' => $operation === 'save' ? $unlock->expires_at->toIso8601String() : null];
        });
    }

    private function validateValue(string $kind, string $value): void
    {
        $valid = match ($kind) {
            'pin' => preg_match('/^[0-9]{4,64}$/D', $value) === 1,
            'pattern' => preg_match('/^[1-9]{4,9}$/D', $value) === 1 && count(array_unique(str_split($value))) === strlen($value),
            'password' => mb_strlen($value) >= 1 && mb_strlen($value) <= 128,
            default => false,
        };
        if (! $valid) {
            throw ValidationException::withMessages(['unlock' => 'Use a 4–64 digit PIN, a pattern of 4–9 distinct dots, or a password up to 128 characters.']);
        }
    }
}
