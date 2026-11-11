<?php

namespace App\Sms;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Optional provider status lookup result. Providers without receipt support
 * return null from SmsProvider::lookupStatus().
 */
final class SmsStatusResult
{
    public readonly SmsProviderStatus $status;

    public readonly ?string $errorCode;

    public readonly ?string $errorMessage;

    public function __construct(
        SmsProviderStatus $status,
        ?string $errorCode = null,
        ?string $errorMessage = null,
    ) {
        $code = $errorCode !== null ? trim($errorCode) : null;

        if ($code !== null && ($code === '' || strlen($code) > 60)) {
            throw new InvalidArgumentException('An SMS status error requires a bounded error code.');
        }

        $this->status = $status;
        $this->errorCode = $code;
        $this->errorMessage = $errorMessage !== null
            ? Str::limit(trim($errorMessage), 500, '')
            : null;
    }
}
