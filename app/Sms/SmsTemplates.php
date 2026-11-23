<?php

namespace App\Sms;

use App\Finance\QuoteMessages;
use InvalidArgumentException;

/**
 * Deterministic, plain-text pilot templates. The rendered body contains only
 * the shop name and the trusted tracking URL; never customer, device, or
 * complaint text.
 */
final class SmsTemplates
{
    public const KEY_INTAKE = 'intake';

    public const KEY_STATUS_UPDATE = 'status_update';

    public const KEY_READY_FOR_COLLECTION = 'ready_for_collection';

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return [self::KEY_INTAKE, self::KEY_STATUS_UPDATE, self::KEY_READY_FOR_COLLECTION];
    }

    public function render(
        string $templateKey,
        string $shopName,
        string $trackingUrl,
        ?string $statusLabel = null,
    ): string {
        $name = trim((string) preg_replace('/\s+/', ' ', $shopName));

        if ($name === '') {
            throw new InvalidArgumentException('The SMS template requires a shop name.');
        }

        if (! preg_match('~^https?://[^/\s]+/\S+$~', $trackingUrl)) {
            throw new InvalidArgumentException('The SMS template requires an absolute tracking URL.');
        }

        $label = trim((string) preg_replace('/\s+/', ' ', (string) $statusLabel));

        return match ($templateKey) {
            self::KEY_INTAKE => $name.': We received your repair. Track progress: '.$trackingUrl,
            self::KEY_STATUS_UPDATE => $label !== ''
                ? $name.': Your repair status is now '.$label.'. Track progress: '.$trackingUrl
                : $name.': Your repair status has been updated. Track progress: '.$trackingUrl,
            QuoteMessages::TYPE => $name.': Your repair quote is ready. Review it here: '.$trackingUrl,
            self::KEY_READY_FOR_COLLECTION => $name.': Your repair is ready for collection. Track progress: '.$trackingUrl,
            default => throw new InvalidArgumentException('Unknown SMS template key.'),
        };
    }
}
