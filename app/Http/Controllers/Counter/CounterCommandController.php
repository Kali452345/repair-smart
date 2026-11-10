<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Support\CounterApiError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CounterCommandController extends Controller
{
    /**
     * Command receipt handling arrives with F05-03 through F05-05.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return CounterApiError::response(
            $request,
            501,
            'NOT_IMPLEMENTED',
            'Counter command receipts are not implemented yet.',
        );
    }
}
