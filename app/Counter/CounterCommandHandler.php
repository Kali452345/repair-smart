<?php

namespace App\Counter;

use App\Models\Branch;
use App\Models\Repair;
use App\Models\Shop;
use App\Models\User;
use App\Repairs\ChangeRepairStatus;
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
        private readonly ChangeRepairStatus $changeRepairStatus,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Shop $shop, string $branchId, CounterCommand $command): array
    {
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

                $result = match ($command->type) {
                    'intake' => $this->intake($actor, $shop, $branch, $command),
                    'set_status' => $this->setStatus($actor, $shop, $branch, $command),
                    default => throw new LogicException('Unsupported counter command type.'),
                };

                $receiptResult = [
                    'op_id' => $command->opId,
                    'repair_id' => $result['repair']->id,
                    'version' => $result['repair']->version,
                    'reference' => $result['repair']->reference,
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
                    repairId: $result['repair']->id,
                );

                return $receipt->result;
            });
        });
    }

    /**
     * @return array{repair: Repair}
     */
    private function intake(User $actor, Shop $shop, Branch $branch, CounterCommand $command): array
    {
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

        return ['repair' => $result->repair];
    }

    /**
     * @return array{repair: Repair}
     */
    private function setStatus(User $actor, Shop $shop, Branch $branch, CounterCommand $command): array
    {
        $repair = Repair::query()
            ->where('shop_id', $shop->id)
            ->where('branch_id', $branch->id)
            ->whereKey($command->repairId)
            ->first();

        if (! $repair) {
            throw (new ModelNotFoundException)->setModel(Repair::class);
        }

        $result = $this->changeRepairStatus->handle(
            repair: $repair,
            newStatus: $command->data['status'],
            expectedVersion: $command->expectedVersion,
            actor: $actor,
        );

        return ['repair' => $result->repair];
    }
}
