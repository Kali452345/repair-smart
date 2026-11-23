<?php

namespace App\Finance;

use App\Audit\AuditLogger;
use App\Models\Repair;
use App\Models\RepairTrackingToken;
use App\Models\Shop;
use App\Models\User;
use App\Support\ApplicationOrigin;
use App\Tracking\TrackingTokens;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

final class RepairFinance
{
    public function quotes(Repair $repair): Builder
    {
        return DB::table('repair_quotes')->where('shop_id', $repair->shop_id)->where('repair_id', $repair->id);
    }

    public function payments(Repair $repair): Builder
    {
        return DB::table('repair_payments')->where('shop_id', $repair->shop_id)->where('repair_id', $repair->id);
    }

    public function snapshot(Repair $repair): array
    {
        $latest = $this->quotes($repair)->orderByDesc('revision')->first();
        $approved = $this->quotes($repair)->where('state', 'accepted')->orderByDesc('revision')->first();
        $received = (int) $this->payments($repair)->sum('amount');

        return [
            'quote' => $latest ? [
                'id' => $latest->id,
                'revision' => $latest->revision,
                'amount' => $latest->amount,
                'scope' => $latest->scope,
                'state' => $latest->state,
                'created_at' => $this->timestamp($latest->created_at),
                'decided_at' => $this->timestamp($latest->decided_at),
                'response_note' => $latest->response_note,
                'source' => $latest->decided_by ? 'staff' : 'customer',
            ] : null,
            'approved' => $approved?->amount,
            'closed' => $repair->status_key === 'collected',
            'received' => $received,
            'outstanding' => $approved ? max(0, $approved->amount - $received) : null,
            'credit' => $approved ? max(0, $received - $approved->amount) : 0,
        ];
    }

    public function totals(Shop $shop, string $branchId): array
    {
        $approved = DB::table('repair_quotes')->selectRaw('DISTINCT ON (repair_id) repair_id, amount')
            ->where('shop_id', $shop->id)->where('state', 'accepted')->orderBy('repair_id')->orderByDesc('revision');
        $payments = DB::table('repair_payments')->selectRaw('repair_id, SUM(amount) AS received')
            ->where('shop_id', $shop->id)->groupBy('repair_id');
        $totals = DB::table('repairs')
            ->leftJoinSub($approved, 'approved', 'approved.repair_id', '=', 'repairs.id')
            ->leftJoinSub($payments, 'payments', 'payments.repair_id', '=', 'repairs.id')
            ->where('repairs.shop_id', $shop->id)->where('repairs.branch_id', $branchId)
            ->selectRaw('COALESCE(SUM(payments.received), 0) AS received, COALESCE(SUM(GREATEST(approved.amount - COALESCE(payments.received, 0), 0)), 0) AS outstanding')
            ->first();

        $responses = DB::table('repair_quotes as quotes')
            ->join('repairs', function ($join): void {
                $join->on('repairs.id', '=', 'quotes.repair_id')->on('repairs.shop_id', '=', 'quotes.shop_id');
            })
            ->join('devices', function ($join): void {
                $join->on('devices.id', '=', 'repairs.device_id')->on('devices.shop_id', '=', 'repairs.shop_id');
            })
            ->where('quotes.shop_id', $shop->id)->where('repairs.branch_id', $branchId)
            ->whereNotNull('quotes.decided_at')
            ->orderByDesc('quotes.decided_at')->orderByDesc('quotes.revision')->orderByDesc('quotes.id')->limit(8)
            ->get(['quotes.id', 'quotes.repair_id', 'quotes.revision', 'quotes.state', 'quotes.decided_at', 'quotes.decided_by', 'repairs.display_number', 'devices.make', 'devices.model'])
            ->map(fn ($row) => [
                'id' => $row->id,
                'repair_id' => $row->repair_id,
                'reference' => 'RS-'.str_pad((string) $row->display_number, 6, '0', STR_PAD_LEFT),
                'device' => trim($row->make.' '.$row->model),
                'revision' => $row->revision,
                'state' => $row->state,
                'decided_at' => $this->timestamp($row->decided_at),
                'source' => $row->decided_by ? 'staff' : 'customer',
            ]);

        return ['received' => (int) $totals->received, 'outstanding' => (int) $totals->outstanding, 'responses' => $responses];
    }

    public function publish(Repair $repair, User $actor, array $data): void
    {
        $existing = $this->quotes($repair)->where('id', $data['operation_id'])->first();
        if ($existing) {
            $this->require($existing->amount === (int) $data['amount'] && $existing->scope === $data['scope'], 'This quote request was already used with different details.');

            return;
        }
        $latest = $this->quotes($repair)->orderByDesc('revision')->first();
        $this->require((int) ($data['revision'] ?? 0) === ($latest?->revision ?? 0), 'Another quote was published. Reload the panel before revising it.');
        $tracking = $this->tracking($repair);
        $this->require($repair->status_key !== 'collected', 'This device has already been collected.');
        $this->require($tracking !== null, 'Create an active tracking link before publishing a quote.');
        $token = TrackingTokens::generate();
        $this->quotes($repair)->where('state', 'pending')->update(['state' => 'superseded']);
        DB::table('repair_quotes')->insert([
            'id' => $data['operation_id'],
            'shop_id' => $repair->shop_id,
            'repair_id' => $repair->id,
            'revision' => ($latest?->revision ?? 0) + 1,
            'amount' => $data['amount'],
            'scope' => $data['scope'],
            'state' => 'pending',
            'tracking_id' => $tracking->id,
            'link_digest' => TrackingTokens::digest($token),
            'link_secret' => Crypt::encryptString($token),
            'created_by' => $actor->id,
            'created_at' => now(),
        ]);
        $this->audit($repair, 'quote.published', $actor, $data['operation_id']);
    }

    public function decide(Repair $repair, string $id, string $decision, ?User $actor = null, ?string $note = null): void
    {
        $latest = $this->quotes($repair)->orderByDesc('revision')->first();
        $this->require($latest?->id === $id, 'A newer quote is available. Review it before responding.');
        if ($latest->state === $decision) {
            return;
        }
        $this->require($repair->status_key !== 'collected' && $latest->state === 'pending', 'This quote can no longer be changed.');
        $this->quotes($repair)->where('id', $id)->update([
            'state' => $decision,
            'decided_at' => now(),
            'decided_by' => $actor?->id,
            'response_note' => $note,
        ]);
        $this->audit($repair, 'quote.'.$decision, $actor, $id);
    }

    public function record(Repair $repair, User $actor, array $data): void
    {
        $id = $data['operation_id'];
        $reference = isset($data['reference']) ? strtoupper(trim($data['reference'])) : null;
        $digest = $reference ? hash_hmac('sha256', $reference, config('app.key')) : null;
        $existing = $this->payments($repair)->where('id', $id)->first();
        if ($existing) {
            $this->require($existing->amount === (int) $data['amount'] && $existing->method === $data['method'] && $existing->reference_digest === $digest, 'This payment request was already used with different details.');

            return;
        }
        $inserted = DB::table('repair_payments')->insertOrIgnore([
            'id' => $id,
            'shop_id' => $repair->shop_id,
            'repair_id' => $repair->id,
            'amount' => $data['amount'],
            'method' => $data['method'],
            'reference' => $reference ? Crypt::encryptString($reference) : null,
            'reference_digest' => $digest,
            'created_by' => $actor->id,
            'created_at' => now(),
        ]);
        $this->require($inserted === 1, 'This payment or Mobile Money reference is already recorded.');
        $this->audit($repair, 'payment.recorded', $actor, $id);
    }

    public function reverse(Repair $repair, User $actor, string $id): void
    {
        $receipt = $this->payments($repair)->where('id', $id)->where('amount', '>', 0)->first();
        $this->require($receipt !== null, 'Payment was not found.');
        if ($this->payments($repair)->where('reverses_id', $id)->exists()) {
            return;
        }
        $reversal = (string) Str::uuid();
        DB::table('repair_payments')->insert([
            'id' => $reversal,
            'shop_id' => $repair->shop_id,
            'repair_id' => $repair->id,
            'amount' => -$receipt->amount,
            'method' => $receipt->method,
            'reverses_id' => $id,
            'created_by' => $actor->id,
            'created_at' => now(),
        ]);
        $this->audit($repair, 'payment.reversed', $actor, $reversal);
    }

    public function tracking(Repair $repair): ?RepairTrackingToken
    {
        return RepairTrackingToken::query()->where('shop_id', $repair->shop_id)->where('repair_id', $repair->id)
            ->whereNull('revoked_at')->whereNull('rotated_at')->first();
    }

    public function link(Repair $repair, RepairTrackingToken $tracking): ?string
    {
        $quote = $this->quotes($repair)->where('tracking_id', $tracking->id)->orderByDesc('revision')->first();

        return $quote ? $this->url($repair->shop, Crypt::decryptString($quote->link_secret)) : null;
    }

    public function url(Shop $shop, string $token): string
    {
        return ApplicationOrigin::get().'/s/'.$shop->slug.'/q/'.$token;
    }

    public function resolve(Shop $shop, string $token): ?stdClass
    {
        return DB::table('repair_quotes')->where('repair_quotes.shop_id', $shop->id)
            ->join('repair_tracking_tokens as tracking', function ($join): void {
                $join->on('tracking.id', '=', 'repair_quotes.tracking_id')
                    ->on('tracking.shop_id', '=', 'repair_quotes.shop_id')
                    ->on('tracking.repair_id', '=', 'repair_quotes.repair_id');
            })
            ->whereNull('tracking.rotated_at')->whereNull('tracking.revoked_at')
            ->where('repair_quotes.link_digest', TrackingTokens::digest($token))
            ->first(['repair_quotes.repair_id', 'tracking.branch_id']);
    }

    public function timestamp(?string $value): ?string
    {
        return $value ? Carbon::parse($value, 'UTC')->toIso8601String() : null;
    }

    private function audit(Repair $repair, string $action, ?User $actor, string $id): void
    {
        app(AuditLogger::class)->record($action, $repair->shop, $repair->branch, $actor, 'repair_finance', $id);
    }

    private function require(bool $valid, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['finance' => $message]);
        }
    }
}
