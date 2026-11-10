<?php

namespace App\Repairs;

use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairChange;
use App\Tenancy\TenantContext;
use InvalidArgumentException;

final class RepairChangeLog
{
    private const RETAINED_CHANGES = 500;

    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Append one change for a repair under the branch write lock.
     */
    public function append(Repair $repair, string $kind = 'upsert'): RepairChange
    {
        if (! in_array($kind, ['upsert', 'removal'], true)) {
            throw new InvalidArgumentException('The repair change kind is invalid.');
        }

        return $this->tenantContext->run($repair->shop_id, function () use ($repair, $kind): RepairChange {
            $branch = Branch::query()
                ->where('shop_id', $repair->shop_id)
                ->whereKey($repair->branch_id)
                ->lockForUpdate()
                ->firstOrFail();

            $seq = $branch->change_cursor + 1;

            $change = RepairChange::create([
                'shop_id' => $repair->shop_id,
                'branch_id' => $repair->branch_id,
                'seq' => $seq,
                'kind' => $kind,
                'repair_id' => $repair->id,
                'repair_version' => $repair->version,
                'projection' => $kind === 'upsert' ? $this->projection($repair) : null,
            ]);

            $branch->change_cursor = $seq;

            if ($seq - $branch->change_floor > self::RETAINED_CHANGES) {
                $floor = $seq - self::RETAINED_CHANGES;

                RepairChange::query()
                    ->where('branch_id', $branch->id)
                    ->where('seq', '<=', $floor)
                    ->delete();

                $branch->change_floor = $floor;
            }

            $branch->save();

            return $change;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function projection(Repair $repair): array
    {
        $repair->loadMissing('device');

        $summary = trim(($repair->device?->make ?? '').' '.($repair->device?->model ?? ''));

        return [
            'repair_id' => $repair->id,
            'reference' => $repair->reference,
            'device_summary' => $summary !== '' ? $summary : 'Device',
            'status' => $repair->status_key,
            'version' => $repair->version,
            'updated_at' => $repair->updated_at?->toIso8601String(),
        ];
    }
}
