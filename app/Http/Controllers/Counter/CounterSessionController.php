<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CounterSessionController extends Controller
{
    /**
     * Return the current private counter session identity.
     */
    public function __invoke(Request $request): JsonResponse
    {
        return response()->json([
            'user_id' => $request->user()->id,
            'csrf_token' => csrf_token(),
        ]);
    }
}
