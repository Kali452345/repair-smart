<?php

namespace App\Counter;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class CounterCommandValidator
{
    private const AUTHORITY_FIELDS = [
        'shop_id',
        'shopId',
        'branch_id',
        'branchId',
        'actor_id',
        'actor_user_id',
        'user_id',
    ];

    private const ENVELOPE_FIELDS = [
        'op_id',
        'type',
        'repair_id',
        'expected_version',
        'data',
    ];

    private const INTAKE_DATA_FIELDS = [
        'customer',
        'device',
        'complaint',
        'condition_note',
        'sms_opt_in',
    ];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function validate(array $payload): CounterCommand
    {
        foreach (self::AUTHORITY_FIELDS as $field) {
            if (array_key_exists($field, $payload)) {
                throw ValidationException::withMessages([
                    'command' => 'The client must not send shop, branch, or actor authority fields.',
                ]);
            }
        }

        if (array_diff(array_keys($payload), self::ENVELOPE_FIELDS) !== []) {
            throw ValidationException::withMessages([
                'command' => 'The command envelope contains unknown fields.',
            ]);
        }

        $validated = Validator::make($payload, [
            'op_id' => ['required', 'uuid'],
            'type' => ['required', 'string', 'in:intake,set_status'],
            'repair_id' => ['sometimes', 'nullable', 'uuid'],
            'expected_version' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'data' => ['required', 'array'],
        ])->validate();

        $type = $validated['type'];
        $repairId = $validated['repair_id'] ?? null;
        $expectedVersion = $validated['expected_version'] ?? null;

        if ($type === 'intake') {
            if ($expectedVersion !== null) {
                throw ValidationException::withMessages([
                    'expected_version' => 'Intake commands must not send an expected version.',
                ]);
            }

            return new CounterCommand(
                opId: $validated['op_id'],
                type: $type,
                repairId: $repairId,
                expectedVersion: null,
                data: $this->intakeData($validated['data']),
            );
        }

        if ($expectedVersion === null) {
            throw ValidationException::withMessages([
                'expected_version' => 'Status commands require a positive expected version.',
            ]);
        }

        if ($repairId === null) {
            throw ValidationException::withMessages([
                'repair_id' => 'Status commands require a repair ID.',
            ]);
        }

        if (array_diff(array_keys($validated['data']), ['status']) !== []) {
            throw ValidationException::withMessages([
                'data' => 'The status command contains unknown fields.',
            ]);
        }

        if (! isset($validated['data']['status']) || ! is_string($validated['data']['status'])) {
            throw ValidationException::withMessages([
                'data.status' => 'Status commands require a status key.',
            ]);
        }

        return new CounterCommand(
            opId: $validated['op_id'],
            type: $type,
            repairId: $repairId,
            expectedVersion: $expectedVersion,
            data: ['status' => $validated['data']['status']],
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function intakeData(array $data): array
    {
        if (array_diff(array_keys($data), self::INTAKE_DATA_FIELDS) !== []) {
            throw ValidationException::withMessages([
                'data' => 'The intake command contains unknown fields.',
            ]);
        }

        Validator::make($data, [
            'customer' => ['required', 'array'],
            'device' => ['required', 'array'],
            'complaint' => ['required', 'string', 'max:500'],
            'condition_note' => ['sometimes', 'nullable', 'string', 'max:250'],
            'sms_opt_in' => ['required', 'boolean'],
        ])->validate();

        $customer = $this->customer($data['customer']);
        $device = $this->device($data['device']);

        return [
            'customer' => $customer,
            'device' => $device,
            'complaint' => $data['complaint'],
            'condition_note' => $data['condition_note'] ?? null,
            'sms_opt_in' => (bool) $data['sms_opt_in'],
        ];
    }

    /**
     * @param  array<string, mixed>  $customer
     * @return array<string, mixed>
     */
    private function customer(array $customer): array
    {
        $allowed = ['id', 'name', 'phone'];

        if (array_diff(array_keys($customer), $allowed) !== []) {
            throw ValidationException::withMessages([
                'data.customer' => 'The customer contains unknown fields.',
            ]);
        }

        if (array_key_exists('id', $customer)) {
            if (count($customer) !== 1) {
                throw ValidationException::withMessages([
                    'data.customer' => 'Choose an existing customer by ID or enter a new customer, not both.',
                ]);
            }

            Validator::make($customer, ['id' => ['required', 'uuid']])->validate();

            return ['id' => $customer['id']];
        }

        Validator::make($customer, [
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
        ])->validate();

        return [
            'name' => $customer['name'],
            'phone' => $customer['phone'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $device
     * @return array<string, mixed>
     */
    private function device(array $device): array
    {
        $allowed = ['id', 'type', 'brand', 'model', 'model_code', 'lock_state', 'catalog_device_id'];

        if (array_diff(array_keys($device), $allowed) !== []) {
            throw ValidationException::withMessages([
                'data.device' => 'The device contains unknown fields.',
            ]);
        }

        if (array_key_exists('id', $device)) {
            if (count($device) !== 1) {
                throw ValidationException::withMessages([
                    'data.device' => 'Choose an existing device by ID or enter a new device, not both.',
                ]);
            }

            Validator::make($device, ['id' => ['required', 'uuid']])->validate();

            return ['id' => $device['id']];
        }

        Validator::make($device, [
            'type' => ['required', 'string', 'max:40'],
            'brand' => ['required', 'string', 'max:40'],
            'model' => ['required', 'string', 'max:40'],
            'model_code' => ['sometimes', 'nullable', 'string', 'max:64'],
            'lock_state' => ['sometimes', 'nullable', 'in:unknown,locked,unlocked'],
            'catalog_device_id' => ['sometimes', 'nullable', 'uuid'],
        ])->validate();

        $normalized = [
            'device_type' => $device['type'],
            'make' => $device['brand'],
            'model' => $device['model'],
            'lock_state' => $device['lock_state'] ?? 'unknown',
        ];

        // Only include the optional catalog key when the client selected one.
        // This keeps frozen v1 command digests unchanged.
        if (array_key_exists('catalog_device_id', $device) && $device['catalog_device_id'] !== null) {
            $normalized['catalog_device_id'] = $device['catalog_device_id'];
        }

        if (filled($device['model_code'] ?? null)) {
            $normalized['model_code'] = trim($device['model_code']);
        }

        return $normalized;
    }
}
