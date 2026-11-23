<?php

namespace App\Logging;

use Throwable;

final class SensitiveDataRedactor
{
    public const REDACTED = '[REDACTED]';

    /**
     * Keys that must never be written raw to logs or audit summaries.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEY_FRAGMENTS = [
        'password',
        'unlock',
        'passcode',
        'pattern',
        'pin',
        'token',
        'secret',
        'authorization',
        'cookie',
        'api_key',
        'apikey',
        'phone',
        'recipient',
        'complaint',
        'condition_note',
        'customer_name',
        'contact_name',
        'full_name',
        'email',
        'address',
        'session',
        'csrf',
        'otp',
    ];

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public function redactArray(array $data): array
    {
        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveKey($key)) {
                $redacted[$key] = self::REDACTED;

                continue;
            }

            if ($value instanceof Throwable) {
                $redacted[$key] = [
                    'class' => $value::class,
                    'message' => $this->redactString($value->getMessage()),
                    'code' => $value->getCode(),
                    'file' => $value->getFile(),
                    'line' => $value->getLine(),
                    'trace' => array_map(
                        fn (array $frame): array => array_intersect_key(
                            $frame,
                            array_flip(['file', 'line', 'class', 'function', 'type']),
                        ),
                        $value->getTrace(),
                    ),
                ];

                continue;
            }

            $redacted[$key] = is_array($value)
                ? $this->redactArray($value)
                : (is_string($value) ? $this->redactString($value) : $value);
        }

        return $redacted;
    }

    public function redactString(string $value): string
    {
        $patterns = [
            '~(/s/[a-z0-9]+(?:-[a-z0-9]+)*/(?:t|q)/)[A-Za-z0-9_-]{32}~i' => '$1'.self::REDACTED,
            '~(/invite/)[A-Za-z0-9_-]{32,128}~' => '$1'.self::REDACTED,
            '/([?&](?:q|query|search|term|key|api_key|apikey)=)[^&\s]+/i' => '$1'.self::REDACTED,
            '/\+?233[\s-]?\d{2}[\s-]?\d{3}[\s-]?\d{4}\b/' => self::REDACTED,
            '/\b0\d{2}[\s-]?\d{3}[\s-]?\d{4}\b/' => self::REDACTED,
            '/\+\d[\d\s-]{6,18}\d/' => self::REDACTED,
            '/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/' => self::REDACTED,
            '/\bBearer\s+[A-Za-z0-9._~+\/=-]{8,}\b/i' => 'Bearer '.self::REDACTED,
            '/\b(password|password_confirmation|session_id|csrf_token|token|secret|api[_-]?key|authorization|otp)\s*[=:]\s*[^\s,;]+/i' => '$1='.self::REDACTED,
            '/\b[A-Fa-f0-9]{32,}\b/' => self::REDACTED,
        ];

        foreach ($patterns as $pattern => $replacement) {
            $value = preg_replace($pattern, $replacement, $value) ?? $value;
        }

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(str_replace('-', '_', $key));

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
