<?php

namespace App\Http\Controllers\Counter;

use App\Finance\QuoteMessages;
use App\Finance\RepairFinance;
use App\Models\Repair;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class CounterFinanceController
{
    public function __invoke(Request $request, string $shopSlug, string $branchId, ?string $repairId = null): JsonResponse
    {
        $access = app(ShopAccessResolver::class)->resolve($request->user(), $shopSlug);
        abort_unless($access && $access->canCreateRepairs() && $access->canAccessBranch($branchId), 403);
        $shop = $access->shop;
        $finance = app(RepairFinance::class);

        return app(TenantContext::class)->run($shop->id, function () use ($request, $access, $shop, $branchId, $repairId, $finance): JsonResponse {
            if ($repairId === null) {
                return response()->json($finance->totals($shop, $branchId));
            }

            $query = Repair::query()->where('shop_id', $shop->id)->where('branch_id', $branchId)->whereKey($repairId);
            $repair = ($request->isMethod('POST') ? $query->lockForUpdate() : $query)->firstOrFail();
            if ($request->isMethod('POST')) {
                $data = $request->validate([
                    'action' => 'required|in:quote,decision,payment,reverse,sms',
                    'operation_id' => 'required_if:action,quote,payment|uuid',
                    'revision' => 'required_if:action,quote|integer|min:0',
                    'quote_id' => 'required_if:action,decision,sms|uuid',
                    'decision' => 'required_if:action,decision|in:accepted,declined',
                    'receipt_id' => 'required_if:action,reverse|uuid',
                    'amount' => 'required_if:action,quote,payment|integer|min:0|max:100000000',
                    'scope' => 'required_if:action,quote|string|max:500',
                    'method' => 'required_if:action,payment|in:cash,momo',
                    'reference' => 'nullable|required_if:method,momo|string|regex:/^[A-Za-z0-9-]{4,60}$/',
                    'verified' => 'accepted_if:action,payment',
                    'confirmed' => 'accepted_if:action,decision',
                    'send_confirmed' => 'sometimes|boolean',
                ]);
                $actor = $request->user();
                match ($data['action']) {
                    'quote' => $finance->publish($repair, $actor, $data),
                    'decision' => $finance->decide($repair, $data['quote_id'], $data['decision'], $actor),
                    'payment' => $this->recordPayment($finance, $repair, $actor, $data),
                    'reverse' => $access->isOwner() ? $finance->reverse($repair, $actor, $data['receipt_id']) : abort(403),
                    'sms' => app(QuoteMessages::class)->request($repair, $data['quote_id'], $actor, $request->boolean('send_confirmed')),
                };
            }

            $snapshot = $finance->snapshot($repair);
            $tracking = $finance->tracking($repair);
            $link = $tracking ? $finance->link($repair, $tracking) : null;

            return response()->json($snapshot + [
                'link' => $link,
                'sms' => $snapshot['quote'] && $link ? app(QuoteMessages::class)->preview($repair, $snapshot['quote']['id'], $link) : null,
                'payments' => $finance->payments($repair)->orderByDesc('created_at')->orderByDesc('id')->limit(30)
                    ->get(['id', 'amount', 'method', 'created_at', 'reverses_id']),
                'can_reverse' => $access->isOwner(),
            ]);
        });
    }

    private function recordPayment(RepairFinance $finance, Repair $repair, User $actor, array $data): void
    {
        if ((int) $data['amount'] <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter a payment greater than zero.']);
        }

        $data['reference'] = $data['method'] === 'momo' ? $data['reference'] : null;
        $finance->record($repair, $actor, $data);
    }
}
