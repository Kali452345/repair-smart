<?php

namespace App\Audit;

use App\Logging\SensitiveDataRedactor;
use App\Models\AuditEvent;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class AuditLogger
{
    public function __construct(
        private readonly SensitiveDataRedactor $redactor,
    ) {}

    /**
     * Record a safe audit event. Changed fields are field names only; callers
     * must not pass values, customer text, tokens, or provider credentials.
     *
     * @param  array<int, string>  $changedFields
     */
    public function record(
        string $action,
        ?Shop $shop = null,
        ?Branch $branch = null,
        ?User $actor = null,
        ?string $targetType = null,
        ?string $targetId = null,
        array $changedFields = [],
        ?string $summary = null,
    ): AuditEvent {
        $this->assertKey($action, 'action');

        if ($targetType !== null) {
            $this->assertKey($targetType, 'target type');
        }

        if ($branch !== null) {
            $shop ??= Shop::query()->find($branch->shop_id);

            if (! $shop || $branch->shop_id !== $shop->id) {
                throw new InvalidArgumentException('The audit branch must belong to the audit shop.');
            }
        }

        foreach ($changedFields as $field) {
            if (! is_string($field)) {
                throw new InvalidArgumentException('Changed audit fields must be strings.');
            }

            $this->assertKey($field, 'changed field');
        }

        $requestId = Context::get('request_id');

        return AuditEvent::create([
            'shop_id' => $shop?->id,
            'branch_id' => $branch?->id,
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId !== null
                ? $this->redactor->redactString(Str::limit($targetId, 64, ''))
                : null,
            'changed_fields' => $changedFields === [] ? null : array_values(array_unique($changedFields)),
            'summary' => $summary !== null
                ? $this->redactor->redactString(Str::limit($summary, 255, ''))
                : null,
            'request_id' => is_string($requestId) && strlen($requestId) <= 64
                ? $requestId
                : null,
        ]);
    }

    private function assertKey(string $value, string $label): void
    {
        if (! preg_match('/^[a-z0-9][a-z0-9_.-]{0,79}$/', $value)) {
            throw new InvalidArgumentException("Invalid audit {$label}: {$value}");
        }
    }
}
