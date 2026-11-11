<?php

namespace Tests\Support;

use App\Sms\SmsMessage;
use App\Sms\SmsProvider;
use App\Sms\SmsSendResult;
use App\Sms\SmsStatusResult;
use Throwable;

/**
 * Deterministic provider fake for automated tests. Queue the next results or
 * let it accept every message with a stable fake ID.
 */
final class FakeSmsProvider implements SmsProvider
{
    /**
     * @var array<int, SmsMessage>
     */
    public array $sent = [];

    /**
     * @var array<int, SmsSendResult>
     */
    private array $queued = [];

    /**
     * @var array<string, SmsStatusResult>
     */
    private array $statuses = [];

    private ?Throwable $throwOnSend = null;

    public function queue(SmsSendResult ...$results): self
    {
        foreach ($results as $result) {
            $this->queued[] = $result;
        }

        return $this;
    }

    public function throwOnSend(Throwable $throwable): self
    {
        $this->throwOnSend = $throwable;

        return $this;
    }

    public function withStatus(string $providerMessageId, SmsStatusResult $status): self
    {
        $this->statuses[$providerMessageId] = $status;

        return $this;
    }

    public function send(SmsMessage $message): SmsSendResult
    {
        $this->sent[] = $message;

        if ($this->throwOnSend) {
            throw $this->throwOnSend;
        }

        return array_shift($this->queued)
            ?? SmsSendResult::accepted('fake-'.str_pad((string) count($this->sent), 6, '0', STR_PAD_LEFT));
    }

    public function lookupStatus(string $providerMessageId): ?SmsStatusResult
    {
        return $this->statuses[$providerMessageId] ?? null;
    }
}
