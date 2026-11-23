<?php

namespace App\Repairs;

use App\Audit\AuditLogger;
use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\RepairUnlock;
use App\Models\User;
use App\Sms\SmsIntentRecorder;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingTokenIssuer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ChangeRepairStatus
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
        private readonly RepairChangeLog $changeLog,
        private readonly TrackingTokenIssuer $trackingTokens,
        private readonly SmsIntentRecorder $smsIntents,
    ) {}

    public function handle(
        Repair $repair,
        string $newStatus,
        int $expectedVersion,
        ?User $actor = null,
    ): RepairStatusChangedResult {
        if ($expectedVersion < 1) {
            throw ValidationException::withMessages([
                'expected_version' => 'The expected version must be a positive integer.',
            ]);
        }

        if (! $repair->shop?->enabled) {
            throw ValidationException::withMessages([
                'shop' => 'The shop is not active.',
            ]);
        }

        return DB::transaction(function () use ($repair, $newStatus, $expectedVersion, $actor): RepairStatusChangedResult {
            return $this->tenantContext->run($repair->shop_id, function () use ($repair, $newStatus, $expectedVersion, $actor): RepairStatusChangedResult {
                $branch = Branch::query()
                    ->where('shop_id', $repair->shop_id)
                    ->whereKey($repair->branch_id)
                    ->where('active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $branch) {
                    throw ValidationException::withMessages([
                        'branch' => 'The repair branch is not active in this shop.',
                    ]);
                }

                $locked = Repair::query()
                    ->where('shop_id', $repair->shop_id)
                    ->whereKey($repair->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->version !== $expectedVersion) {
                    throw new RepairVersionConflictException(
                        currentVersion: $locked->version,
                        currentStatus: $locked->status_key,
                    );
                }

                $fromStatus = $locked->status_key;

                if ($fromStatus === $newStatus) {
                    throw ValidationException::withMessages([
                        'status' => 'The repair is already in that status.',
                    ]);
                }

                if (! RepairStatusTransitions::canTransition($fromStatus, $newStatus)) {
                    throw ValidationException::withMessages([
                        'status' => 'That status transition is not allowed.',
                    ]);
                }

                $target = RepairStatus::query()
                    ->where('shop_id', $repair->shop_id)
                    ->where('key', $newStatus)
                    ->where('active', true)
                    ->first();

                if (! $target) {
                    throw ValidationException::withMessages([
                        'status' => 'The target status is not active in this shop.',
                    ]);
                }

                $locked->status_key = $newStatus;
                $locked->version++;
                $locked->save();

                if ($newStatus === 'collected') {
                    RepairUnlock::where('shop_id', $repair->shop_id)->whereKey($locked->id)->delete();
                }

                $event = RepairStatusEvent::create([
                    'shop_id' => $repair->shop_id,
                    'branch_id' => $repair->branch_id,
                    'repair_id' => $repair->id,
                    'repair_version' => $locked->version,
                    'from_status' => $fromStatus,
                    'to_status' => $newStatus,
                    'public_label' => $target->public_label,
                    'actor_user_id' => $actor?->id,
                ]);

                $this->auditLogger->record(
                    action: 'repair.status_changed',
                    shop: $repair->shop,
                    branch: $branch,
                    actor: $actor,
                    targetType: 'repair',
                    targetId: $repair->id,
                    changedFields: ['status_key', 'version'],
                    summary: 'Changed a repair status.',
                );

                // Collected repairs stay in the branch feed as read-only history.
                $this->changeLog->append($locked, 'upsert');

                $trackingUrl = $this->trackingTokens->currentUrl($locked);

                if ($newStatus === 'ready') {
                    $this->smsIntents->recordReady(
                        repair: $locked,
                        event: $event,
                        trackingUrl: $trackingUrl,
                    );
                } else {
                    $this->smsIntents->recordStatusUpdate(
                        repair: $locked,
                        event: $event,
                        trackingUrl: $trackingUrl,
                    );
                }

                return new RepairStatusChangedResult(
                    repair: $locked->refresh(),
                    event: $event,
                );
            });
        });
    }
}
