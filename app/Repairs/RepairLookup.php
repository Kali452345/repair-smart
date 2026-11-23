<?php

namespace App\Repairs;

use App\Customers\PhoneNormalizer;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Repair;
use App\Models\Shop;
use App\Models\User;
use App\Tenancy\ShopAccess;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

final class RepairLookup
{
    private const LIMIT = 20;

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ShopAccessResolver $accessResolver,
        private readonly PhoneNormalizer $phoneNormalizer,
    ) {}

    /**
     * @return array<int, array{id: string, name: string, phone: string|null}>
     */
    public function customers(User $actor, Shop $shop, Branch $branch, string $term): array
    {
        $term = $this->term($term);

        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branch, $term): array {
            $branch = $this->branch($shop, $branch);
            $access = $this->access($actor, $shop, $branch);
            abort_if($access->isTechnician(), 403, 'Customer search is unavailable for your role.');

            $query = Customer::query()
                ->where('shop_id', $shop->id);

            if ($access->isFrontDesk()) {
                $query->whereHas('repairs', fn ($repairs) => $repairs
                    ->where('shop_id', $shop->id)
                    ->where('branch_id', $branch->id));
            }

            $this->applyCustomerSearch($query, $term);

            return $query
                ->orderBy('name')
                ->limit(self::LIMIT)
                ->get(['id', 'name', 'phone'])
                ->toArray();
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function repairs(User $actor, Shop $shop, Branch $branch, string $term): array
    {
        $term = $this->term($term);

        return $this->tenantContext->run($shop->id, function () use ($actor, $shop, $branch, $term): array {
            $branch = $this->branch($shop, $branch);
            $access = $this->access($actor, $shop, $branch);
            $isTechnician = $access->isTechnician();
            if ($isTechnician && ! preg_match('/^(?:RS-)?0*\d+$/i', $term)) {
                throw ValidationException::withMessages(['q' => 'Enter the repair reference from the device label.']);
            }

            $query = Repair::query()
                ->where('shop_id', $shop->id)
                ->where('branch_id', $branch->id);

            $query->where(function ($repairs) use ($term, $isTechnician): void {
                if (! $isTechnician) {
                    $repairs->whereHas('customer', function ($customers) use ($term): void {
                        $this->applyCustomerSearch($customers, $term);
                    });
                }

                if (preg_match('/^(?:RS-)?0*(\d+)$/i', $term, $matches)) {
                    $repairs->orWhere('display_number', (int) $matches[1]);
                }
            });

            return $query
                ->with($isTechnician ? ['device:id,device_type,make,model,model_code'] : ['customer:id,name,phone', 'device:id,device_type,make,model,model_code'])
                ->orderByDesc('updated_at')
                ->limit(self::LIMIT)
                ->get([
                    'id',
                    'branch_id',
                    'customer_id',
                    'device_id',
                    'display_number',
                    'status_key',
                    'version',
                    'updated_at',
                ])
                ->map(function (Repair $repair) use ($isTechnician): array {
                    $result = $repair->toArray();
                    unset($result['device']);
                    $result['reference'] = $repair->reference;
                    $result['device_summary'] = trim(($repair->device?->make ?? '').' '.($repair->device?->model ?? ''));
                    if ($repair->device?->model_code) {
                        $result['device_summary'] .= ' · '.$repair->device->model_code;
                    }
                    if ($isTechnician) {
                        unset($result['customer_id'], $result['device_id'], $result['customer']);
                    }

                    return $result;
                })
                ->all();
        });
    }

    private function term(string $term): string
    {
        $term = trim($term);

        if (mb_strlen($term) < 2 || mb_strlen($term) > 100) {
            throw ValidationException::withMessages([
                'q' => 'Enter between 2 and 100 characters.',
            ]);
        }

        return $term;
    }

    private function branch(Shop $shop, Branch $branch): Branch
    {
        $branch = Branch::query()
            ->where('shop_id', $shop->id)
            ->whereKey($branch->id)
            ->where('active', true)
            ->first();

        if (! $branch) {
            throw ValidationException::withMessages([
                'branch' => 'Select an active branch in this shop.',
            ]);
        }

        return $branch;
    }

    private function access(User $actor, Shop $shop, Branch $branch): ShopAccess
    {
        $access = $this->accessResolver->forShop($actor, $shop);

        if (! $access || ! $access->canAccessBranch($branch)) {
            throw new AuthorizationException('You do not have access to this branch.');
        }

        return $access;
    }

    private function applyCustomerSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function ($customers) use ($like, $term): void {
            $customers->where('name', 'ilike', $like);

            try {
                $phone = $this->phoneNormalizer->normalize($term);

                if ($phone) {
                    $customers->orWhere('phone', $phone);
                }
            } catch (ValidationException) {
                // Non-phone terms still search by name.
            }
        });
    }
}
