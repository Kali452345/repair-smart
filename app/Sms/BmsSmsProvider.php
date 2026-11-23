<?php

namespace App\Sms;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * BMS Africa (mNotify API v2.0) SMS adapter.
 *
 * Uses POST /api/sms/quick?key=... for transactional dispatch and
 * GET /api/campaign/{id}?key=... for delivery-report reconciliation.
 * The Sender ID is derived from each shop's name on the SmsMessage (1-11
 * characters), with optional config fallback. The API key and recipient phone
 * numbers are never logged or echoed in returned error messages.
 */
final class BmsSmsProvider implements SmsProvider
{
    private const DEFAULT_PURPOSE = 'Customer repair check-in, quote, and ready-for-collection notifications';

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
                'BMS Africa SMS API key is not configured.',
            );
        }

        $senderId = $message->senderId
            ?? $settings['sender_id']
            ?? SmsMessage::formatSenderId((string) $this->config->get('app.name', 'RepairSmart'));

        if ($senderId === null || $senderId === '') {
            return SmsSendResult::failed(
                'provider_not_configured',
                'A valid shop sender ID is required to send SMS.',
            );
        }

        $to = ltrim($message->recipient, '+');
        $url = $settings['base_url'].'/api/sms/quick?key='.rawurlencode($settings['api_key']);

        try {
            $response = Http::timeout($settings['timeout'])
                ->connectTimeout($settings['connect_timeout'])
                ->acceptJson()
                ->asJson()
                ->post($url, [
                    'recipient' => [$to],
                    'sender' => $senderId,
                    'message' => $message->body,
                    'is_schedule' => false,
                    'schedule_date' => '',
                ]);
        } catch (ConnectionException) {
            return SmsSendResult::ambiguous(
                'connection_error',
                'The BMS Africa SMS connection did not complete.',
            );
        } catch (Throwable) {
            return SmsSendResult::ambiguous(
                'transport_error',
                'The BMS Africa SMS request did not complete.',
            );
        }

        $result = $this->classifySend($response);

        if ($result->errorCode === 'invalid_source') {
            $this->registerSenderId($senderId);

            if ($settings['sender_id'] !== null && $settings['sender_id'] !== $senderId) {
                try {
                    $fallbackResponse = Http::timeout($settings['timeout'])
                        ->connectTimeout($settings['connect_timeout'])
                        ->acceptJson()
                        ->asJson()
                        ->post($url, [
                            'recipient' => [$to],
                            'sender' => $settings['sender_id'],
                            'message' => $message->body,
                            'is_schedule' => false,
                            'schedule_date' => '',
                        ]);

                    return $this->classifySend($fallbackResponse);
                } catch (ConnectionException) {
                    return SmsSendResult::ambiguous(
                        'connection_error',
                        'The BMS Africa SMS connection did not complete.',
                    );
                } catch (Throwable) {
                    return SmsSendResult::ambiguous(
                        'transport_error',
                        'The BMS Africa SMS request did not complete.',
                    );
                }
            }
        }

        return $result;
    }

    /**
     * Register a shop's derived Sender ID with BMS Africa (/api/senderid/register).
     */
    public function registerSenderId(string $shopNameOrSenderId, string $purpose = self::DEFAULT_PURPOSE): bool
    {
        if (! $this->config->get('services.sms_delivery_enabled', true)) {
            return false;
        }

        $settings = $this->settings();
        $senderId = SmsMessage::formatSenderId($shopNameOrSenderId);

        if ($settings === null || $senderId === null) {
            return false;
        }

        $url = $settings['base_url'].'/api/senderid/register?key='.rawurlencode($settings['api_key']);

        try {
            $response = Http::timeout($settings['timeout'])
                ->connectTimeout($settings['connect_timeout'])
                ->acceptJson()
                ->asJson()
                ->post($url, [
                    'sender_name' => $senderId,
                    'purpose' => $purpose,
                ]);
        } catch (Throwable) {
            return false;
        }

        $body = $response->json();
        $status = is_array($body) && is_string($body['status'] ?? null)
            ? strtolower(trim($body['status']))
            : '';
        $error = is_array($body) && is_string($body['error'] ?? null)
            ? strtolower(trim($body['error']))
            : '';

        return ($response->successful() && $status === 'success')
            || str_contains($error, 'already exist');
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

        $id = trim($providerMessageId);

        if ($id === '') {
            return null;
        }

        $url = $settings['base_url'].'/api/campaign/'.rawurlencode($id).'?key='.rawurlencode($settings['api_key']);

        try {
            $response = Http::timeout($settings['timeout'])
                ->connectTimeout($settings['connect_timeout'])
                ->acceptJson()
                ->get($url);
        } catch (Throwable) {
            return new SmsStatusResult(
                SmsProviderStatus::Unknown,
                'lookup_failed',
                'The BMS Africa status lookup did not complete.',
            );
        }

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            return new SmsStatusResult(
                SmsProviderStatus::Unknown,
                'lookup_failed',
                'BMS Africa did not return a usable status.',
            );
        }

        $body = $response->json();

        if (! is_array($body)) {
            return new SmsStatusResult(
                SmsProviderStatus::Unknown,
                'lookup_failed',
                'BMS Africa returned an invalid status payload.',
            );
        }

        $report = $body['report'] ?? null;
        $status = null;

        if (is_array($report)) {
            if ($report === [] && strtolower((string) ($body['status'] ?? '')) === 'success') {
                return new SmsStatusResult(SmsProviderStatus::Accepted);
            }

            if (isset($report['status']) && is_string($report['status'])) {
                $status = $report['status'];
            } elseif (isset($report[0]) && is_array($report[0]) && is_string($report[0]['status'] ?? null)) {
                $status = $report[0]['status'];
            }
        } elseif (is_string($body['status'] ?? null) && ! array_key_exists('report', $body)) {
            $status = $body['status'];
        }

        return match (is_string($status) ? strtolower(trim($status)) : null) {
            'delivered' => new SmsStatusResult(SmsProviderStatus::Delivered),
            'submitted', 'sent', 'pending', 'queued', 'processing', 'scheduled' => new SmsStatusResult(SmsProviderStatus::Accepted),
            'undelivered', 'failed', 'rejected', 'expired', 'blacklisted', 'dnd', 'error', 'unroutable' => new SmsStatusResult(
                SmsProviderStatus::Failed,
                'bms_delivery_failed',
                'BMS Africa reports that the message was not delivered.',
            ),
            default => new SmsStatusResult(
                SmsProviderStatus::Unknown,
                'unknown_status',
                'BMS Africa returned an unrecognized delivery status.',
            ),
        };
    }

    private function classifySend(Response $response): SmsSendResult
    {
        $httpStatus = $response->status();
        $body = $response->json();

        if ($httpStatus === 429) {
            return SmsSendResult::failed(
                'rate_limited',
                'BMS Africa rate-limited the request.',
                $this->retryAfter($response),
                true,
            );
        }

        if ($httpStatus === 408) {
            return SmsSendResult::ambiguous(
                'provider_timeout',
                'BMS Africa did not respond before the request timed out.',
            );
        }

        if ($httpStatus >= 500) {
            return SmsSendResult::failed(
                'provider_unavailable',
                'BMS Africa is temporarily unavailable.',
                $this->retryAfter($response),
                true,
            );
        }

        // BMS returns HTTP 401 when a Sender ID is not yet registered or approved,
        // so inspect the error payload before falling back to generic 401/402/403 codes.
        if (is_array($body) && ($httpStatus >= 400 || strtolower(trim((string) ($body['status'] ?? ''))) === 'error' || isset($body['error']))) {
            return $this->classifyFailurePayload($body, $httpStatus);
        }

        if ($httpStatus === 401) {
            return SmsSendResult::failed(
                'authentication_failed',
                'BMS Africa rejected the SMS API key.',
            );
        }

        if ($httpStatus === 402) {
            return SmsSendResult::failed(
                'insufficient_credit',
                'The BMS Africa SMS account needs credit.',
            );
        }

        if ($httpStatus === 403) {
            return SmsSendResult::failed(
                'forbidden',
                'BMS Africa refused the request; check API key permissions and sender ID approval.',
            );
        }

        if ($response->successful() && ! is_array($body)) {
            return SmsSendResult::ambiguous(
                'invalid_response',
                'BMS Africa returned an unrecognized response.',
            );
        }

        $status = is_array($body) && is_string($body['status'] ?? null)
            ? strtolower(trim($body['status']))
            : null;
        $code = is_array($body) && is_scalar($body['code'] ?? null)
            ? trim((string) $body['code'])
            : null;

        if ($httpStatus >= 400 || $status === 'error') {
            return $this->classifyFailurePayload(is_array($body) ? $body : [], $httpStatus);
        }

        if ($status === 'success' && ($code === null || $code === '' || $code === '2000')) {
            $summary = is_array($body['summary'] ?? null) ? $body['summary'] : [];
            $totalSent = is_numeric($summary['total_sent'] ?? null) ? (int) $summary['total_sent'] : null;
            $internationalDropped = is_numeric($summary['international_dropped'] ?? null)
                ? (int) $summary['international_dropped']
                : 0;
            $totalRejected = is_numeric($summary['total_rejected'] ?? null)
                ? (int) $summary['total_rejected']
                : 0;

            if ($totalSent === 0 && $internationalDropped > 0) {
                return SmsSendResult::failed(
                    'unroutable',
                    'BMS Africa does not route Quick SMS to this international destination.',
                );
            }

            if ($totalSent === 0 && $totalRejected > 0) {
                return SmsSendResult::failed(
                    'invalid_destination',
                    'BMS Africa rejected the recipient number.',
                );
            }

            $messageId = is_scalar($summary['_id'] ?? null)
                ? trim((string) $summary['_id'])
                : '';

            return $messageId !== ''
                ? SmsSendResult::accepted($messageId)
                : SmsSendResult::ambiguous(
                    'missing_message_id',
                    'BMS Africa accepted the request without a campaign ID; reconcile before retrying.',
                );
        }

        return SmsSendResult::ambiguous(
            'unknown_status',
            'BMS Africa returned an unrecognized delivery status.',
        );
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function classifyFailurePayload(array $body, int $httpStatus): SmsSendResult
    {
        $hint = strtolower(trim(implode(' ', array_filter([
            is_scalar($body['code'] ?? null) ? (string) $body['code'] : null,
            is_string($body['message'] ?? null) ? $body['message'] : null,
            is_string($body['error'] ?? null) ? $body['error'] : null,
        ]))));

        if (str_contains($hint, 'sender')) {
            return SmsSendResult::failed('invalid_source', 'The shop Sender ID is registered on BMS Africa and awaiting BMS approval.');
        }

        if (str_contains($hint, 'key') || str_contains($hint, 'unauthor') || str_contains($hint, 'auth')) {
            return SmsSendResult::failed('authentication_failed', 'BMS Africa rejected the SMS API key.');
        }

        if (str_contains($hint, 'credit') || str_contains($hint, 'balance') || str_contains($hint, 'insufficient') || str_contains($hint, 'wallet')) {
            return SmsSendResult::failed('insufficient_credit', 'The BMS Africa SMS account needs credit.');
        }

        if ($httpStatus === 401) {
            return SmsSendResult::failed('authentication_failed', 'BMS Africa rejected the SMS API key.');
        }

        if ($httpStatus === 402) {
            return SmsSendResult::failed('insufficient_credit', 'The BMS Africa SMS account needs credit.');
        }

        if ($httpStatus === 403) {
            return SmsSendResult::failed('forbidden', 'BMS Africa refused the request; check API key permissions and sender ID approval.');
        }

        if (str_contains($hint, 'international')) {
            return SmsSendResult::failed('unroutable', 'BMS Africa does not route Quick SMS to this international destination.');
        }

        if (str_contains($hint, 'recipient') || str_contains($hint, 'number') || str_contains($hint, 'contact')) {
            return SmsSendResult::failed('invalid_destination', 'BMS Africa rejected the recipient number.');
        }

        if ($httpStatus === 400 || $httpStatus === 422) {
            return SmsSendResult::failed('invalid_request', 'BMS Africa rejected the request as malformed.');
        }

        return SmsSendResult::failed('provider_rejected', 'BMS Africa rejected the request.');
    }

    private function retryAfter(Response $response): ?int
    {
        $value = $response->header('Retry-After');

        return is_numeric($value) ? max(0, (int) $value) : null;
    }

    /**
     * @return array{api_key: string, sender_id: string|null, base_url: string, timeout: int, connect_timeout: int}|null
     */
    private function settings(): ?array
    {
        $config = (array) $this->config->get('services.bms.sms', []);
        $apiKey = trim((string) ($config['api_key'] ?? ''));
        $senderId = trim((string) ($config['sender_id'] ?? ''));
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');

        if ($apiKey === '') {
            return null;
        }

        if ($senderId !== '' && (! preg_match('/^[A-Za-z0-9 _.-]{1,11}$/', $senderId) || ! preg_match('/[A-Za-z0-9]/', $senderId))) {
            return null;
        }

        if (! preg_match('~^https://[^/]+$~', $baseUrl)) {
            return null;
        }

        return [
            'api_key' => $apiKey,
            'sender_id' => $senderId !== '' ? $senderId : null,
            'base_url' => $baseUrl,
            'timeout' => max(1, (int) ($config['timeout'] ?? 10)),
            'connect_timeout' => max(1, (int) ($config['connect_timeout'] ?? 5)),
        ];
    }
}
