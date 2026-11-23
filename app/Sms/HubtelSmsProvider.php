<?php

namespace App\Sms;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Hubtel Business SMS adapter. The contract receives normalized E.164; this
 * adapter strips the leading plus for Hubtel and keeps credentials/sender in
 * protected server configuration. Only mapped, sanitized classifications are
 * returned; provider bodies and recipient numbers are never logged.
 */
final class HubtelSmsProvider implements SmsProvider
{
    public function __construct(
        private readonly Repository $config,
    ) {}

    public function send(SmsMessage $message): SmsSendResult
    {
        if (! $this->config->get('services.sms_delivery_enabled', true)) {
            return SmsSendResult::failed('delivery_paused', 'SMS delivery is paused for recovery.');
        }

        $settings = $this->settings();

        if ($settings === null) {
            return SmsSendResult::failed(
                'provider_not_configured',
                'Hubtel SMS credentials and sender ID are not configured.',
            );
        }

        $to = ltrim($message->recipient, '+');

        try {
            $response = Http::withBasicAuth($settings['client_id'], $settings['client_secret'])
                ->timeout($settings['timeout'])
                ->connectTimeout($settings['connect_timeout'])
                ->acceptJson()
                ->asJson()
                ->post($settings['base_url'].'/v1/messages/send', [
                    'From' => $settings['sender_id'],
                    'To' => $to,
                    'Content' => $message->body,
                ]);
        } catch (ConnectionException) {
            return SmsSendResult::ambiguous(
                'connection_error',
                'The Hubtel SMS connection did not complete.',
            );
        } catch (Throwable) {
            return SmsSendResult::ambiguous(
                'transport_error',
                'The Hubtel SMS request did not complete.',
            );
        }

        return $this->classifySend($response);
    }

    public function lookupStatus(string $providerMessageId): ?SmsStatusResult
    {
        if (! $this->config->get('services.sms_delivery_enabled', true)) {
            return null;
        }

        $settings = $this->settings();

        if ($settings === null) {
            return null;
        }

        try {
            $response = Http::withBasicAuth($settings['client_id'], $settings['client_secret'])
                ->timeout($settings['timeout'])
                ->connectTimeout($settings['connect_timeout'])
                ->acceptJson()
                ->get($settings['base_url'].'/v1/messages/'.rawurlencode($providerMessageId));
        } catch (Throwable) {
            return new SmsStatusResult(
                SmsProviderStatus::Unknown,
                'lookup_failed',
                'The Hubtel status lookup did not complete.',
            );
        }

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            return new SmsStatusResult(
                SmsProviderStatus::Unknown,
                'lookup_failed',
                'Hubtel did not return a usable status.',
            );
        }

        $status = $response->json('status');

        return match (is_string($status) ? strtolower(trim($status)) : null) {
            'delivered' => new SmsStatusResult(SmsProviderStatus::Delivered),
            'sent', 'pending' => new SmsStatusResult(SmsProviderStatus::Accepted),
            'blacklisted', 'undeliverable', 'failed', 'unrouteable', 'error', 'rejected', 'nack' => new SmsStatusResult(
                SmsProviderStatus::Failed,
                'hubtel_delivery_failed',
                'Hubtel reports that the message was not delivered.',
            ),
            default => new SmsStatusResult(
                SmsProviderStatus::Unknown,
                'unknown_status',
                'Hubtel returned an unrecognized delivery status.',
            ),
        };
    }

    private function classifySend(Response $response): SmsSendResult
    {
        $httpStatus = $response->status();

        if ($httpStatus === 401) {
            return SmsSendResult::failed(
                'authentication_failed',
                'Hubtel rejected the SMS credentials.',
            );
        }

        if ($httpStatus === 402) {
            return SmsSendResult::failed(
                'insufficient_credit',
                'The Hubtel SMS account needs credit.',
            );
        }

        if ($httpStatus === 403) {
            return SmsSendResult::failed(
                'forbidden',
                'Hubtel refused the request; check IP allowlisting and sender approval.',
            );
        }

        if ($httpStatus === 429) {
            return SmsSendResult::failed(
                'rate_limited',
                'Hubtel rate-limited the request.',
                $this->retryAfter($response),
                true,
            );
        }

        if ($httpStatus === 408) {
            return SmsSendResult::ambiguous(
                'provider_timeout',
                'Hubtel did not respond before the request timed out.',
            );
        }

        if ($httpStatus >= 500) {
            return SmsSendResult::failed(
                'provider_unavailable',
                'Hubtel is temporarily unavailable.',
                $this->retryAfter($response),
                true,
            );
        }

        $body = $response->json();

        if ($response->successful() && ! is_array($body)) {
            return SmsSendResult::ambiguous(
                'invalid_response',
                'Hubtel returned an unrecognized response.',
            );
        }

        $status = is_array($body) && is_numeric($body['status'] ?? null)
            ? (int) $body['status']
            : null;
        $messageId = is_array($body) && is_string($body['messageId'] ?? null)
            ? trim($body['messageId'])
            : null;

        if ($httpStatus >= 400) {
            return $status !== null
                ? $this->classifyStatus($status)
                : SmsSendResult::failed('provider_rejected', 'Hubtel rejected the request.');
        }

        if ($status === 0) {
            return $messageId !== null && $messageId !== ''
                ? SmsSendResult::accepted($messageId)
                : SmsSendResult::ambiguous(
                    'missing_message_id',
                    'Hubtel accepted the request without a message ID; reconcile before retrying.',
                );
        }

        return $status !== null
            ? $this->classifyStatus($status)
            : SmsSendResult::ambiguous(
                'invalid_response',
                'Hubtel returned an unrecognized response.',
            );
    }

    private function classifyStatus(int $status): SmsSendResult
    {
        return match ($status) {
            0 => SmsSendResult::ambiguous('invalid_response', 'Hubtel returned an incomplete response.'),
            1 => SmsSendResult::failed('invalid_destination', 'Hubtel rejected the recipient number.'),
            2 => SmsSendResult::failed('invalid_source', 'Hubtel rejected the sender ID.'),
            3 => SmsSendResult::failed('content_too_long', 'The SMS content is too long for Hubtel.'),
            4 => SmsSendResult::failed('unroutable', 'Hubtel could not route the SMS.'),
            5 => SmsSendResult::failed('invalid_delivery_time', 'Hubtel rejected the delivery time.'),
            6 => SmsSendResult::failed('rejected_content', 'Hubtel rejected the SMS content.'),
            7 => SmsSendResult::failed('parameter_not_allowed', 'Hubtel rejected an unsupported parameter.'),
            8 => SmsSendResult::failed('invalid_parameter', 'Hubtel rejected a parameter.'),
            12 => SmsSendResult::failed('insufficient_credit', 'The Hubtel SMS account needs credit.'),
            100 => SmsSendResult::failed('invalid_request', 'Hubtel rejected the request as malformed.'),
            default => SmsSendResult::ambiguous(
                'unknown_status',
                'Hubtel returned an unrecognized delivery status.',
            ),
        };
    }

    private function retryAfter(Response $response): ?int
    {
        $value = $response->header('Retry-After');

        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    /**
     * @return array{client_id: string, client_secret: string, sender_id: string, base_url: string, timeout: int, connect_timeout: int}|null
     */
    private function settings(): ?array
    {
        $config = (array) $this->config->get('services.hubtel.sms', []);
        $clientId = trim((string) ($config['client_id'] ?? ''));
        $clientSecret = trim((string) ($config['client_secret'] ?? ''));
        $senderId = trim((string) ($config['sender_id'] ?? ''));
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');

        if ($clientId === '' || $clientSecret === '' || $senderId === '') {
            return null;
        }

        if (! preg_match('/^[A-Za-z0-9]{1,11}$/', $senderId)) {
            return null;
        }

        if (! preg_match('~^https://[^/]+$~', $baseUrl)) {
            return null;
        }

        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'sender_id' => $senderId,
            'base_url' => $baseUrl,
            'timeout' => max(1, (int) ($config['timeout'] ?? 10)),
            'connect_timeout' => max(1, (int) ($config['connect_timeout'] ?? 5)),
        ];
    }
}
