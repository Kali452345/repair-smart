<?php

namespace App\Http\Middleware;

use App\Support\CounterApiError;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyCounterOrigin
{
    /**
     * Require unsafe counter requests to come from the trusted application origin.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = $this->origin((string) config('app.url'));

        if ($expected === null) {
            return CounterApiError::response(
                $request,
                500,
                'SERVER_ERROR',
                'The application origin is not configured.',
            );
        }

        $fetchSite = strtolower((string) $request->headers->get('Sec-Fetch-Site', ''));

        if (in_array($fetchSite, ['cross-site', 'same-site'], true)) {
            return $this->reject($request);
        }

        $origin = strtolower((string) $request->headers->get('Origin', ''));

        if ($origin !== '') {
            return $this->origin($origin) === $expected
                ? $next($request)
                : $this->reject($request);
        }

        $referer = strtolower((string) $request->headers->get('Referer', ''));

        if ($referer !== '') {
            return $this->origin($referer) === $expected
                ? $next($request)
                : $this->reject($request);
        }

        if ($this->isUnsafe($request)) {
            return $this->reject($request);
        }

        return $next($request);
    }

    private function reject(Request $request): Response
    {
        return CounterApiError::response(
            $request,
            403,
            'CROSS_ORIGIN_REQUEST',
            'The request did not originate from the counter application.',
        );
    }

    private function isUnsafe(Request $request): bool
    {
        return ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
    }

    private function origin(string $url): ?string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        $origin = strtolower($parts['scheme']).'://'.strtolower($parts['host']);

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }
}
