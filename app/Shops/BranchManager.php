<?php

namespace App\Shops;

use App\Audit\AuditLogger;
use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class BranchManager
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function create(Shop $shop, string $name, ?User $actor = null): Branch
    {
        $this->assertShopActive($shop);
        $name = $this->validatedName($name);

        return DB::transaction(function () use ($shop, $name, $actor): Branch {
            return $this->tenantContext->run($shop->id, function () use ($shop, $name, $actor): Branch {
                try {
                    $branch = Branch::create([
                        'shop_id' => $shop->id,
                        'name' => $name,
                        'active' => true,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    throw $this->duplicateName();
                }

                $this->auditLogger->record(
                    action: 'branch.created',
                    shop: $shop,
                    branch: $branch,
                    actor: $actor,
                    targetType: 'branch',
                    targetId: $branch->id,
                    changedFields: ['name', 'active'],
                    summary: 'Created a branch.',
                );

                return $branch;
            });
        });
    }

    public function rename(Branch $branch, string $name, ?User $actor = null): Branch
    {
        $shop = $branch->shop;
        $this->assertShopActive($shop);
        $name = $this->validatedName($name);

        if (! $branch->active) {
            throw ValidationException::withMessages([
                'branch' => 'Inactive branches cannot be edited.',
            ]);
        }

        return DB::transaction(function () use ($branch, $shop, $name, $actor): Branch {
            return $this->tenantContext->run($shop->id, function () use ($branch, $shop, $name, $actor): Branch {
                try {
                    $branch->name = $name;
                    $branch->save();
                } catch (UniqueConstraintViolationException) {
                    throw $this->duplicateName();
                }

                $this->auditLogger->record(
                    action: 'branch.renamed',
                    shop: $shop,
                    branch: $branch,
                    actor: $actor,
                    targetType: 'branch',
                    targetId: $branch->id,
                    changedFields: ['name'],
                    summary: 'Renamed a branch.',
                );

                return $branch;
            });
        });
    }

    public function deactivate(Branch $branch, ?User $actor = null): Branch
    {
        if (! $branch->active) {
            return $branch;
        }

        $shop = $branch->shop;

        $activeCount = $this->tenantContext->run(
            $branch->shop_id,
            fn () => Branch::query()
                ->where('shop_id', $branch->shop_id)
                ->where('active', true)
                ->count(),
        );

        if ($activeCount <= 1 && $shop?->enabled) {
            throw ValidationException::withMessages([
                'branch' => 'The only active branch cannot be deactivated.',
            ]);
        }

        return DB::transaction(function () use ($branch, $shop, $actor): Branch {
            return $this->tenantContext->run($branch->shop_id, function () use ($branch, $shop, $actor): Branch {
                $branch->active = false;
                $branch->save();

                $this->auditLogger->record(
                    action: 'branch.deactivated',
                    shop: $shop,
                    branch: $branch,
                    actor: $actor,
                    targetType: 'branch',
                    targetId: $branch->id,
                    changedFields: ['active'],
                    summary: 'Deactivated a branch.',
                );

                return $branch;
            });
        });
    }

    public function reactivate(Branch $branch, ?User $actor = null): Branch
    {
        if ($branch->active) {
            return $branch;
        }

        $shop = $branch->shop;
        $this->assertShopActive($shop);

        return DB::transaction(function () use ($branch, $shop, $actor): Branch {
            return $this->tenantContext->run($branch->shop_id, function () use ($branch, $shop, $actor): Branch {
                try {
                    $branch->active = true;
                    $branch->save();
                } catch (UniqueConstraintViolationException) {
                    throw $this->duplicateName();
                }

                $this->auditLogger->record(
                    action: 'branch.reactivated',
                    shop: $shop,
                    branch: $branch,
                    actor: $actor,
                    targetType: 'branch',
                    targetId: $branch->id,
                    changedFields: ['active'],
                    summary: 'Reactivated a branch.',
                );

                return $branch;
            });
        });
    }

    private function validatedName(string $name): string
    {
        $name = trim($name);

        Validator::make(
            ['name' => $name],
            ['name' => ['required', 'string', 'max:80']],
        )->validate();

        return $name;
    }

    private function assertShopActive(?Shop $shop): void
    {
        if (! $shop?->enabled) {
            throw ValidationException::withMessages([
                'shop' => 'The shop is not active.',
            ]);
        }
    }

    private function duplicateName(): ValidationException
    {
        return ValidationException::withMessages([
            'name' => 'An active branch with that name already exists.',
        ]);
    }
}
