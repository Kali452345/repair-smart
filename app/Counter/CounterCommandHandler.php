<?php

namespace App\Counter;

use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use LogicException;

final class CounterCommandHandler
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly OperationReceipts $receipts,
        private readonly IntakeValidator $intakeValidator,
        private readonly CreateRepair $createRepair,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Shop $shop, string $branchId, CounterCommand $command): array
    {
        if ($command->type !== 'intake') {
            throw new LogicException('Only intake commands are handled at this checkpoint.');
        }

        return DB::transaction(function () use ($actor, $shop, $branchId, $command): array {
            return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branchId, $command): array {
                $branch = Branch::query()
                    ->where('shop_id', $shop->id)
                    ->whereKey($branchId)
                    ->where('active', true)
                    ->first();

                if (! $branch) {
                    throw (new ModelNotFoundException)->setModel(Branch::class);
                }

                $existing = $this->receipts->resolve(
                    actor: $actor,
                    shop: $shop,
                    branch: $branch,
                    opId: $command->opId,
                    commandType: $command->type,
                    command: $command->digestPayload(),
                );

                if ($existing) {
                    return $existing->result;
                }

                $intake = $this->intakeValidator->validate(
                    shop: $shop,
                    branch: $branch,
                    input: $command->data,
                    actor: $actor,
                );

                $result = $this->createRepair->handle(
                    intake: $intake,
                    actor: $actor,
                    repairId: $command->repairId,
                );

                $receiptResult = [
                    'op_id' => $command->opId,
                    'repair_id' => $result->repair->id,
                    'version' => $result->repair->version,
                    'reference' => $result->repair->reference,
                    'accepted_at' => now()->toIso8601String(),
                ];

                $receipt = $this->receipts->record(
                    actor: $actor,
                    shop: $shop,
                    branch: $branch,
                    opId: $command->opId,
                    commandType: $command->type,
                    command: $command->digestPayload(),
                    result: $receiptResult,
                    repairId: $result->repair->id,
                );

                return $receipt->result;
            });
        });
    }
}
