<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CounterApiError
{
    /**
     * @param  array<string, array<int, string>>  $fields
     * @param  array<string, mixed>  $details
     * @param  array<string, string>  $headers
     */
    public static function response(
        Request $request,
        int $status,
        string $code,
        string $message,
        array $fields = [],
        array $details = [],
        array $headers = [],
    ): JsonResponse {
        $requestId = $request->attributes->get('request_id');

        return response()->json(
            [
                'error' => [
                    'code' => $code,
                    'message' => $message,
                    'fields' => $fields,
                    ...($details === [] ? [] : ['details' => $details]),
                ],
                'request_id' => is_string($requestId) ? $requestId : null,
            ],
            $status,
            $headers,
        );
    }
}
