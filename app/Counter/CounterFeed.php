<?php

namespace App\Counter;

use App\Finance\RepairFinance;
use App\Models\Branch;
use App\Models\Repair;
use App\Models\RepairChange;
use App\Models\RepairStatus;
use App\Models\RepairStatusEvent;
use App\Models\RepairTrackingToken;
use App\Models\RepairUnlock;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Models\User;
use App\Repairs\RepairChangeLog;
use App\Repairs\RepairStatusTransitions;
use App\Tenancy\ShopAccess;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use App\Tracking\TrackingLinks;
use App\Tracking\TrackingTokenIssuer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class CounterFeed
{
    private const BOOTSTRAP_LIMIT = 100;

    /** Recently collected repairs stay visible as a read-only record. */
    private const COLLECTED_LIMIT = 30;

    private const CHANGE_PAGE_LIMIT = 50;

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ShopAccessResolver $accessResolver,
        private readonly RepairChangeLog $changeLog,
        private readonly TrackingTokenIssuer $trackingTokenIssuer,
        private readonly TrackingLinks $trackingLinks,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function bootstrap(User $actor, Shop $shop, string $branchId): array
    {
        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branchId): array {
            // Reads only need to keep the branch cursor stable while the
            // snapshot is assembled. A shared lock lets concurrent
            // bootstraps proceed; writers still take an exclusive lock.
            $branch = Branch::query()
                ->where('shop_id', $shop->id)
                ->whereKey($branchId)
                ->where('active', true)
                ->sharedLock()
                ->first();

            if (! $branch) {
                throw (new ModelNotFoundException)->setModel(Branch::class);
            }

            $this->authorize($actor, $shop, $branch);

            $settings = ShopSettings::query()
                ->where('shop_id', $shop->id)
                ->first();

            $statuses = RepairStatus::query()
                ->where('shop_id', $shop->id)
                ->orderBy('sort_order')
                ->orderBy('key')
                ->get();

            $active = Repair::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $branch->id)
                ->where('status_key', '!=', 'collected')
                ->with('device')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(self::BOOTSTRAP_LIMIT)
                ->get();

            // Collecting a device must not erase it from the counter: keep
            // the most recent collected repairs so staff can confirm the handover.
            $collected = Repair::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $branch->id)
                ->where('status_key', 'collected')
                ->with('device')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(self::COLLECTED_LIMIT)
                ->get();

            $recent = $active->concat($collected)
                ->sortByDesc(fn (Repair $repair): string => $repair->updated_at?->format('Y-m-d H:i:s.u').'|'.$repair->id)
                ->values();

            $now = now();

            return [
                'user_id' => $actor->id,
                'shop' => [
                    'id' => $shop->id,
                    'slug' => $shop->slug,
                    'name' => $shop->name,
                ],
                'branch' => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                ],
                'settings_revision' => $settings?->revision ?? 1,
                'brand' => $this->brand($shop, $settings),
                'statuses' => $statuses->map(fn (RepairStatus $status): array => [
                    'key' => $status->key,
                    'staff_label' => $status->staff_label,
                    'public_label' => $status->public_label,
                    'sort_order' => $status->sort_order,
                ])->all(),
                'transitions' => RepairStatusTransitions::ALLOWED,
                'cursor' => (string) $branch->change_cursor,
                'recent' => $recent
                    ->map(fn (Repair $repair): array => $this->changeLog->projection($repair))
                    ->all(),
                'server_time' => $now->toIso8601String(),
                'lease_expires_at' => $now->copy()->addDay()->toIso8601String(),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function changes(User $actor, Shop $shop, string $branchId, int $after): array
    {
        if ($after < 0) {
            throw new CursorResetRequiredException;
        }

        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branchId, $after): array {
            $branch = Branch::query()
                ->where('shop_id', $shop->id)
                ->whereKey($branchId)
                ->where('active', true)
                ->first();

            if (! $branch) {
                throw (new ModelNotFoundException)->setModel(Branch::class);
            }

            $this->authorize($actor, $shop, $branch);

            if ($after < $branch->change_floor || $after > $branch->change_cursor) {
                throw new CursorResetRequiredException;
            }

            $rows = RepairChange::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $branch->id)
                ->where('seq', '>', $after)
                ->orderBy('seq')
                ->limit(self::CHANGE_PAGE_LIMIT + 1)
                ->get();

            $hasMore = $rows->count() > self::CHANGE_PAGE_LIMIT;
            $rows = $rows->take(self::CHANGE_PAGE_LIMIT);

            $changes = $rows->map(fn (RepairChange $change): array => [
                'seq' => (string) $change->seq,
                'kind' => $change->kind,
                'repair_id' => $change->repair_id,
                'repair_version' => $change->repair_version,
                'repair' => $change->projection,
            ])->all();

            $nextCursor = $rows->isEmpty()
                ? $after
                : (int) $rows->last()->seq;

            $settingsRevision = ShopSettings::query()
                ->where('shop_id', $shop->id)
                ->value('revision') ?? 1;

            $now = now();

            return [
                'changes' => $changes,
                'next_cursor' => (string) $nextCursor,
                'has_more' => $hasMore,
                'settings_revision' => (int) $settingsRevision,
                'lease_expires_at' => $now->copy()->addDay()->toIso8601String(),
            ];
        });
    }

    /**
     * @return array{repair_id: string, url: string}
     */
    public function trackingLink(User $actor, Shop $shop, string $branchId, string $repairId): array
    {
        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branchId, $repairId): array {
            $branch = $this->activeBranch($shop, $branchId);
            $access = $this->authorize($actor, $shop, $branch);
            abort_if($access->isTechnician(), 403, 'Your role cannot share customer tracking links.');

            $repair = Repair::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $branch->id)
                ->whereKey($repairId)
                ->first();

            if (! $repair) {
                throw (new ModelNotFoundException)->setModel(Repair::class);
            }

            $tracking = RepairTrackingToken::query()
                ->where('shop_id', $shop->id)
                ->where('repair_id', $repair->id)
                ->whereNull('rotated_at')
                ->whereNull('revoked_at')
                ->first();

            if (! $tracking) {
                throw (new ModelNotFoundException)->setModel(RepairTrackingToken::class);
            }

            return [
                'repair_id' => $repair->id,
                'url' => app(RepairFinance::class)->link($repair, $tracking)
                    ?? $this->trackingLinks->url($shop, $this->trackingTokenIssuer->reveal($tracking)),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function config(User $actor, Shop $shop, string $branchId): array
    {
        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branchId): array {
            $branch = $this->activeBranch($shop, $branchId);
            $this->authorize($actor, $shop, $branch);

            $settings = ShopSettings::query()
                ->where('shop_id', $shop->id)
                ->first();

            return [
                'settings_revision' => $settings?->revision ?? 1,
                'brand' => $this->brand($shop, $settings),
                'statuses' => $this->statuses($shop),
                'transitions' => RepairStatusTransitions::ALLOWED,
                'server_time' => now()->toIso8601String(),
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function repair(User $actor, Shop $shop, string $branchId, string $repairId): array
    {
        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branchId, $repairId): array {
            $branch = $this->activeBranch($shop, $branchId);
            $access = $this->authorize($actor, $shop, $branch);

            $repair = Repair::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $branch->id)
                ->whereKey($repairId)
                ->with($access->isTechnician() ? ['device'] : ['device', 'customer'])
                ->first();

            if (! $repair) {
                throw (new ModelNotFoundException)->setModel(Repair::class);
            }

            $status = RepairStatus::query()
                ->where('shop_id', $shop->id)
                ->where('key', $repair->status_key)
                ->first();

            $latestEvent = RepairStatusEvent::query()
                ->where('shop_id', $shop->id)
                ->where('repair_id', $repair->id)
                ->orderByDesc('repair_version')
                ->first();

            $summary = trim(($repair->device?->make ?? '').' '.($repair->device?->model ?? ''));

            return [
                'settings_revision' => (int) (ShopSettings::query()
                    ->where('shop_id', $shop->id)
                    ->value('revision') ?? 1),
                'repair' => [
                    'id' => $repair->id,
                    'reference' => $repair->reference,
                    'branch_id' => $repair->branch_id,
                    'version' => $repair->version,
                    'status_key' => $repair->status_key,
                    'status_label' => $status?->staff_label,
                    'device_summary' => $summary !== '' ? $summary : 'Device',
                    'device' => [
                        'type' => $repair->device?->device_type,
                        'make' => $repair->device?->make,
                        'model' => $repair->device?->model,
                        'model_code' => $repair->device?->model_code,
                        'lock_state' => $repair->device?->lock_state?->value,
                    ],
                    'customer' => $access->isTechnician() ? null : [
                        'name' => $repair->customer?->name,
                        'phone' => $repair->customer?->phone,
                    ],
                    'complaint' => $repair->complaint,
                    'condition_note' => $repair->condition_note,
                    'sms_opt_in' => $access->isTechnician() ? null : $repair->sms_opt_in,
                    'allowed_transitions' => RepairStatusTransitions::allowed($repair->status_key),
                    'latest_event' => $latestEvent ? [
                        'label' => $latestEvent->public_label,
                        'version' => $latestEvent->repair_version,
                        'at' => $latestEvent->created_at?->toIso8601String(),
                    ] : null,
                    'history' => RepairStatusEvent::where('shop_id', $shop->id)->where('repair_id', $repair->id)
                        ->orderByDesc('repair_version')->limit(50)->get()->reverse()->values()
                        ->map(fn ($event) => ['label' => $event->public_label, 'version' => $event->repair_version, 'at' => $event->created_at?->toIso8601String()])->all(),
                    'unlock' => RepairUnlock::where('shop_id', $shop->id)->whereKey($repair->id)
                        ->where('expires_at', '>', now())->first(['repair_id', 'kind', 'expires_at'])?->only(['kind', 'expires_at']),
                    'updated_at' => $repair->updated_at?->toIso8601String(),
                ],
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function label(User $actor, Shop $shop, string $branchId, string $repairId): array
    {
        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branchId, $repairId): array {
            $branch = $this->activeBranch($shop, $branchId);
            $this->authorize($actor, $shop, $branch);
            $repair = Repair::where('shop_id', $shop->id)->where('branch_id', $branch->id)
                ->whereKey($repairId)->with('device:id,make,model,model_code')
                ->firstOrFail(['id', 'shop_id', 'branch_id', 'device_id', 'display_number', 'created_at']);

            return [
                'shop_name' => $shop->name,
                'branch_name' => $branch->name,
                'reference' => $repair->reference,
                'device_summary' => trim(($repair->device?->make ?? '').' '.($repair->device?->model ?? '')),
                'model_code' => $repair->device?->model_code,
                'received_at' => $repair->created_at?->format('d M Y'),
            ];
        });
    }

    private function brand(Shop $shop, ?ShopSettings $settings): array
    {
        $digest = $settings?->logo_digest;

        return [
            'name' => $shop->name,
            'brand_color' => $settings?->brand_color ?? '#0F766E',
            'logo_url' => $digest
                ? route('public.logo', ['shop' => $shop->slug, 'digest' => $digest])
                : null,
        ];
    }

    private function activeBranch(Shop $shop, string $branchId, bool $lock = false): Branch
    {
        $query = Branch::query()
            ->where('shop_id', $shop->id)
            ->whereKey($branchId)
            ->where('active', true);

        if ($lock) {
            $query->lockForUpdate();
        }

        $branch = $query->first();

        if (! $branch) {
            throw (new ModelNotFoundException)->setModel(Branch::class);
        }

        return $branch;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function statuses(Shop $shop): array
    {
        return RepairStatus::query()
            ->where('shop_id', $shop->id)
            ->orderBy('sort_order')
            ->orderBy('key')
            ->get()
            ->map(fn (RepairStatus $status): array => [
                'key' => $status->key,
                'staff_label' => $status->staff_label,
                'public_label' => $status->public_label,
                'sort_order' => $status->sort_order,
            ])
            ->all();
    }

    private function authorize(User $actor, Shop $shop, Branch $branch): ShopAccess
    {
        $access = $this->accessResolver->forShop($actor, $shop);

        if (! $access || ! $access->canAccessBranch($branch)) {
            throw new AuthorizationException('You do not have access to this branch.');
        }

        return $access;
    }
}
