<?php

namespace App\Repairs;

use App\Customers\PhoneNormalizer;
use App\Enums\DeviceLockState;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Device;
use App\Models\DeviceCatalogEntry;
use App\Models\Shop;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class IntakeValidator
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ShopAccessResolver $accessResolver,
        private readonly PhoneNormalizer $phoneNormalizer,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function validate(Shop $shop, Branch $branch, array $input, User $actor): ValidatedIntake
    {
        return $this->tenantContext->run($shop->id, function () use ($shop, $branch, $input, $actor): ValidatedIntake {
            $branch = Branch::query()
                ->where('shop_id', $shop->id)
                ->whereKey($branch->id)
                ->where('active', true)
                ->first();

            if (! $branch) {
                throw ValidationException::withMessages([
                    'branch' => 'Select an active branch in this shop.',
                ]);
            }

            $access = $this->accessResolver->forShop($actor, $shop);

            if (! $access || ! $access->canAccessBranch($branch)) {
                throw ValidationException::withMessages([
                    'branch' => 'You do not have access to this branch.',
                ]);
            }

            abort_unless($access->canCreateRepairs(), 403, 'Your role cannot create repairs.');

            $validated = Validator::make($input, [
                'customer' => ['required', 'array'],
                'customer.id' => ['sometimes', 'uuid'],
                'customer.name' => ['sometimes', 'string', 'max:80'],
                'customer.phone' => ['sometimes', 'nullable', 'string', 'max:32'],
                'device' => ['required', 'array'],
                'device.id' => ['sometimes', 'uuid'],
                'device.device_type' => ['sometimes', 'string', 'max:40'],
                'device.make' => ['sometimes', 'string', 'max:40'],
                'device.model' => ['sometimes', 'string', 'max:40'],
                'device.model_code' => ['sometimes', 'nullable', 'string', 'max:64'],
                'device.lock_state' => ['sometimes', 'nullable', 'in:unknown,locked,unlocked'],
                'device.catalog_device_id' => ['sometimes', 'nullable', 'uuid'],
                'complaint' => ['required', 'string', 'max:500'],
                'condition_note' => ['sometimes', 'nullable', 'string', 'max:250'],
                'sms_opt_in' => ['required', 'boolean'],
            ])->validate();

            $customerInput = $validated['customer'];
            $deviceInput = $validated['device'];
            $existingCustomerId = $customerInput['id'] ?? null;
            $newCustomerProvided = isset($customerInput['name']) || array_key_exists('phone', $customerInput);

            if ($existingCustomerId && $newCustomerProvided) {
                throw ValidationException::withMessages([
                    'customer' => 'Choose an existing customer or enter a new customer, not both.',
                ]);
            }

            $customer = null;
            $customerName = null;
            $customerPhone = null;

            if ($existingCustomerId) {
                $customerQuery = Customer::query()
                    ->where('shop_id', $shop->id);

                if ($access->isFrontDesk()) {
                    $customerQuery->whereHas('repairs', fn ($repairs) => $repairs
                        ->where('shop_id', $shop->id)
                        ->where('branch_id', $branch->id));
                }

                $customer = $customerQuery->whereKey($existingCustomerId)->first();

                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customer.id' => 'The selected customer is not in this shop.',
                    ]);
                }

                $customerPhone = $customer->phone;
            } else {
                $customerName = trim((string) ($customerInput['name'] ?? ''));

                if ($customerName === '') {
                    throw ValidationException::withMessages([
                        'customer.name' => 'Enter the customer name.',
                    ]);
                }

                $customerPhone = $this->phoneNormalizer->normalize($customerInput['phone'] ?? null);
            }

            $existingDeviceId = $deviceInput['id'] ?? null;
            $newDeviceProvided = isset($deviceInput['device_type'])
                || isset($deviceInput['make'])
                || isset($deviceInput['model'])
                || isset($deviceInput['model_code'])
                || isset($deviceInput['lock_state']);

            if ($existingDeviceId && $newDeviceProvided) {
                throw ValidationException::withMessages([
                    'device' => 'Choose an existing device or enter a new device, not both.',
                ]);
            }

            $device = null;
            $deviceType = null;
            $deviceMake = null;
            $deviceModel = null;
            $deviceCatalogId = null;
            $lockState = null;

            if ($existingDeviceId) {
                if (! $customer) {
                    throw ValidationException::withMessages([
                        'device.id' => 'Select an existing customer before choosing an existing device.',
                    ]);
                }

                $device = Device::query()
                    ->where('shop_id', $shop->id)
                    ->where('customer_id', $customer->id)
                    ->whereKey($existingDeviceId)
                    ->first();

                if (! $device) {
                    throw ValidationException::withMessages([
                        'device.id' => 'The selected device does not belong to this customer in this shop.',
                    ]);
                }
            } else {
                $deviceType = trim((string) ($deviceInput['device_type'] ?? ''));
                $deviceMake = trim((string) ($deviceInput['make'] ?? ''));
                $deviceModel = trim((string) ($deviceInput['model'] ?? ''));

                if ($deviceType === '' || $deviceMake === '' || $deviceModel === '') {
                    throw ValidationException::withMessages([
                        'device' => 'Enter the device type, make, and model.',
                    ]);
                }

                $lockState = DeviceLockState::tryFrom((string) ($deviceInput['lock_state'] ?? DeviceLockState::Unknown->value))
                    ?? DeviceLockState::Unknown;
                $catalogId = $deviceInput['catalog_device_id'] ?? null;

                if ($catalogId !== null) {
                    $catalogEntry = DeviceCatalogEntry::query()
                        ->whereKey($catalogId)
                        ->where('status', DeviceCatalogEntry::STATUS_PUBLISHED)
                        ->first();

                    if (! $catalogEntry) {
                        throw ValidationException::withMessages([
                            'device.catalog_device_id' => 'Select a published catalog device.',
                        ]);
                    }

                    $deviceCatalogId = $catalogEntry->id;
                }
            }

            $smsOptIn = (bool) $validated['sms_opt_in'];

            if ($smsOptIn && blank($customerPhone)) {
                throw ValidationException::withMessages([
                    'sms_opt_in' => 'A valid customer phone is required when SMS is enabled.',
                ]);
            }

            return new ValidatedIntake(
                shop: $shop,
                branch: $branch,
                customer: $customer,
                customerName: $customerName,
                customerPhone: $customerPhone,
                device: $device,
                deviceType: $deviceType,
                deviceMake: $deviceMake,
                deviceModel: $deviceModel,
                deviceCatalogId: $deviceCatalogId,
                lockState: $lockState,
                complaint: trim($validated['complaint']),
                conditionNote: blank($validated['condition_note'] ?? null)
                    ? null
                    : trim($validated['condition_note']),
                smsOptIn: $smsOptIn,
                recipientPhone: $smsOptIn ? $customerPhone : null,
                deviceModelCode: $device ? $device->model_code : (filled($deviceInput['model_code'] ?? null) ? trim($deviceInput['model_code']) : null),
            );
        });
    }
}
