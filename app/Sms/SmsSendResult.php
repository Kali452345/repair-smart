<?php

namespace App\Sms;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * A normalized provider send result. `accepted` means the provider took
 * responsibility and supplied an ID; it is not proof of handset delivery.
 * `ambiguous` means the request may have reached the provider and must not be
 * resent blindly.
 */
final class SmsSendResult
{
    private function __construct(
        public readonly SmsSendOutcome $outcome,
        public readonly ?string $providerMessageId = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null,
        public readonly ?int $retryAfterSeconds = null,
        public readonly bool $retryable = false,
    ) {}

    public static function accepted(string $providerMessageId): self
    {
        if (trim($providerMessageId) === '' || strlen($providerMessageId) > 120) {
            throw new InvalidArgumentException('An accepted SMS requires a bounded provider message ID.');
        }

        return new self(
            outcome: SmsSendOutcome::Accepted,
            providerMessageId: $providerMessageId,
        );
    }

    public static function failed(
        string $errorCode,
        string $errorMessage,
        ?int $retryAfterSeconds = null,
        bool $retryable = false,
    ): self {
        if ($retryAfterSeconds !== null && $retryAfterSeconds < 0) {
            throw new InvalidArgumentException('The SMS retry delay cannot be negative.');
        }

        return self::problem(
            outcome: SmsSendOutcome::Failed,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
            retryAfterSeconds: $retryAfterSeconds,
            retryable: $retryable,
        );
    }

    public static function ambiguous(string $errorCode, string $errorMessage): self
    {
        return self::problem(
            outcome: SmsSendOutcome::Ambiguous,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
        );
    }

    public function isAccepted(): bool
    {
        return $this->outcome === SmsSendOutcome::Accepted;
    }

    private static function problem(
        SmsSendOutcome $outcome,
        string $errorCode,
        string $errorMessage,
        ?int $retryAfterSeconds = null,
        bool $retryable = false,
    ): self {
        $errorCode = trim($errorCode);

        if ($errorCode === '' || strlen($errorCode) > 60) {
            throw new InvalidArgumentException('An SMS error requires a bounded error code.');
        }

        return new self(
            outcome: $outcome,
            errorCode: $errorCode,
            errorMessage: Str::limit(trim($errorMessage), 500, ''),
            retryAfterSeconds: $retryAfterSeconds,
            retryable: $retryable,
        );
    }
}
