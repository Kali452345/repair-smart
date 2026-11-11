<?php

namespace App\Sms;

use InvalidArgumentException;

/**
 * The provider contract receives an already-normalized E.164 recipient. Any
 * provider-specific recipient formatting belongs inside the adapter.
 */
final class SmsMessage
{
    public readonly string $recipient;

    public readonly string $body;

    public function __construct(string $recipient, string $body)
    {
        if (! preg_match('/^\+[1-9]\d{7,14}$/', $recipient)) {
            throw new InvalidArgumentException('The SMS recipient must be normalized E.164.');
        }

        $body = trim($body);

        if ($body === '') {
            throw new InvalidArgumentException('The SMS body cannot be empty.');
        }

        $this->recipient = $recipient;
        $this->body = $body;
    }
}
