<?php

namespace App\Http\Middleware;

use App\Support\CounterApiError;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceCounterJson
{
    private const MAX_BODY_BYTES = 8 * 1024;

    /**
     * Require JSON acceptance, JSON request bodies, and bounded command bodies.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $accept = strtolower((string) $request->headers->get('Accept', ''));

        if (! preg_match('~application/(?:[a-z0-9.+-]+\+)?json~i', $accept)) {
            return CounterApiError::response(
                $request,
                406,
                'NOT_ACCEPTABLE',
                'Accept application/json for counter API requests.',
            );
        }

        if ($this->isUnsafe($request)) {
            $contentType = strtolower((string) $request->headers->get('Content-Type', ''));

            if (! preg_match('~^application/(?:[a-z0-9.+-]+\+)?json~i', $contentType)) {
                return CounterApiError::response(
                    $request,
                    415,
                    'UNSUPPORTED_MEDIA_TYPE',
                    'Send command bodies as application/json.',
                );
            }

            $declaredLength = (int) $request->server('CONTENT_LENGTH', 0);
            $actualLength = strlen($request->getContent());

            if ($declaredLength > self::MAX_BODY_BYTES || $actualLength > self::MAX_BODY_BYTES) {
                return CounterApiError::response(
                    $request,
                    413,
                    'PAYLOAD_TOO_LARGE',
                    'Counter commands must be 8 KiB or smaller.',
                );
            }
        }

        return $next($request);
    }

    private function isUnsafe(Request $request): bool
    {
        return ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
    }
}
