<?php

namespace App\Enums;

enum SmsDeliveryState: string
{
    case Pending = 'pending';
    case Sending = 'sending';
    case Accepted = 'accepted';
    case Delivered = 'delivered';
    case RetryWait = 'retry_wait';
    case Failed = 'failed';
    case Ambiguous = 'ambiguous';
    case Suppressed = 'suppressed';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $state): string => $state->value, self::cases());
    }

    public function isDueState(): bool
    {
        return in_array($this, [self::Pending, self::RetryWait], true);
    }
}
