<?php

namespace App\Http\Controllers\Counter;

use App\Counter\CounterCommandHandler;
use App\Counter\CounterCommandValidator;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Support\CounterApiError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;

class CounterCommandController extends Controller
{
    public function __construct(
        private readonly CounterCommandValidator $validator,
        private readonly CounterCommandHandler $handler,
    ) {}

    public function __invoke(Request $request, string $shopSlug, string $branchId): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return CounterApiError::response(
                $request,
                400,
                'INVALID_JSON',
                'The command body must be valid JSON.',
            );
        }

        if (! is_array($payload) || array_is_list($payload)) {
            return CounterApiError::response(
                $request,
                400,
                'INVALID_JSON',
                'The command body must be a JSON object.',
            );
        }

        $command = $this->validator->validate($payload);

        if ($command->type !== 'intake') {
            return CounterApiError::response(
                $request,
                501,
                'NOT_IMPLEMENTED',
                'Status commands are not implemented yet.',
            );
        }

        $shop = Shop::query()
            ->where('slug', $shopSlug)
            ->where('enabled', true)
            ->first();

        abort_unless($shop, 404);

        return response()->json(
            $this->handler->handle($request->user(), $shop, $branchId, $command),
        );
    }
}
