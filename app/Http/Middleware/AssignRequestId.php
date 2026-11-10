<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestId
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $existing = $request->attributes->get('request_id');
        $requestId = is_string($existing) ? $existing : $this->requestId($request);

        $request->attributes->set('request_id', $requestId);
        Context::add('request_id', $requestId);

        try {
            $response = $next($request);
        } finally {
            Context::forget('request_id');
        }

        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }

    private function requestId(Request $request): string
    {
        $candidate = (string) $request->headers->get('X-Request-ID', '');

        return preg_match('/^[A-Za-z0-9._:-]{8,64}$/', $candidate)
            ? $candidate
            : Str::uuid7()->toString();
    }
}
