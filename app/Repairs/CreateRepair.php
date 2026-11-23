<?php

namespace App\Repairs;

use App\Audit\AuditLogger;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\User;
use App\Sms\SmsIntentRecorder;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingLinks;
use App\Tracking\TrackingTokenIssuer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class CreateRepair
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
        private readonly RepairChangeLog $changeLog,
        private readonly TrackingTokenIssuer $trackingTokens,
        private readonly TrackingLinks $trackingLinks,
        private readonly SmsIntentRecorder $smsIntents,
    ) {}

    public function handle(
        ValidatedIntake $intake,
        ?User $actor = null,
        ?string $repairId = null,
    ): RepairIntakeResult {
        if (! $intake->shop->enabled) {
            throw ValidationException::withMessages([
                'shop' => 'The shop is not active.',
            ]);
        }

        if ($repairId !== null && ! Str::isUuid($repairId)) {
            throw new InvalidArgumentException('The repair ID must be a UUID.');
        }

        return DB::transaction(function () use ($intake, $actor, $repairId): RepairIntakeResult {
            return $this->tenantContext->run($intake->shop->id, function () use ($intake, $actor, $repairId): RepairIntakeResult {
                $branch = Branch::query()
                    ->where('shop_id', $intake->shop->id)
                    ->whereKey($intake->branch->id)
                    ->where('active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $branch) {
                    throw ValidationException::withMessages([
                        'branch' => 'Select an active branch in this shop.',
                    ]);
                }

                $status = RepairStatus::query()
                    ->where('shop_id', $intake->shop->id)
                    ->where('key', 'received')
                    ->where('active', true)
                    ->sole();

                $customer = $intake->customer;

                if (! $customer) {
                    $customer = Customer::create([
                        'shop_id' => $intake->shop->id,
                        'name' => $intake->customerName,
                        'phone' => $intake->customerPhone,
                    ]);
                }

                $device = $intake->device;

                if (! $device) {
                    $device = Device::create([
                        'shop_id' => $intake->shop->id,
                        'customer_id' => $customer->id,
                        'device_type' => $intake->deviceType,
                        'make' => $intake->deviceMake,
                        'model' => $intake->deviceModel,
                        'model_code' => $intake->deviceModelCode,
                        'catalog_device_id' => $intake->deviceCatalogId,
                        'lock_state' => $intake->lockState,
                    ]);
                }

                $displayNumber = $branch->next_display_number;
                $branch->next_display_number++;
                $branch->save();

                $repair = new Repair;
                $repair->id = $repairId ?? (string) Str::uuid7();
                $repair->shop_id = $intake->shop->id;
                $repair->branch_id = $branch->id;
                $repair->customer_id = $customer->id;
                $repair->device_id = $device->id;
                $repair->display_number = $displayNumber;
                $repair->status_key = 'received';
                $repair->version = 1;
                $repair->complaint = $intake->complaint;
                $repair->condition_note = $intake->conditionNote;
                $repair->sms_opt_in = $intake->smsOptIn;
                $repair->sms_recipient_phone = $intake->recipientPhone;
                $repair->save();

                $event = RepairStatusEvent::create([
                    'shop_id' => $intake->shop->id,
                    'branch_id' => $branch->id,
                    'repair_id' => $repair->id,
                    'repair_version' => 1,
                    'from_status' => null,
                    'to_status' => 'received',
                    'public_label' => $status->public_label,
                    'actor_user_id' => $actor?->id,
                ]);

                $this->auditLogger->record(
                    action: 'repair.intake',
                    shop: $intake->shop,
                    branch: $branch,
                    actor: $actor,
                    targetType: 'repair',
                    targetId: $repair->id,
                    changedFields: ['customer', 'device', 'status', 'version'],
                    summary: 'Created a repair intake.',
                );

                $this->changeLog->append($repair, 'upsert');
                $issuedTracking = $this->trackingTokens->issue($repair, $actor);
                $trackingUrl = $this->trackingLinks->url($intake->shop, $issuedTracking->token);

                $this->smsIntents->recordIntake(
                    repair: $repair,
                    event: $event,
                    trackingUrl: $trackingUrl,
                );

                return new RepairIntakeResult(
                    repair: $repair->refresh(),
                    event: $event,
                    customer: $customer,
                    device: $device,
                    branch: $branch,
                );
            });
        });
    }
}
