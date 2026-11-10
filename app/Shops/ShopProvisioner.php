<?php

namespace App\Shops;

use App\Audit\AuditLogger;
use App\Models\Branch;
use App\Models\RepairStatus;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ShopProvisioner
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function provision(
        string $name,
        string $slug,
        string $branchName,
        ?User $actor = null,
    ): Shop {
        $name = trim($name);
        $slug = trim($slug);
        $branchName = trim($branchName);

        Validator::make(
            ['name' => $name, 'slug' => $slug, 'branch_name' => $branchName],
            [
                'name' => ['required', 'string', 'max:80'],
                'slug' => [
                    'required',
                    'string',
                    'max:40',
                    'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                    Rule::unique('shops', 'slug'),
                ],
                'branch_name' => ['required', 'string', 'max:80'],
            ],
        )->validate();

        return DB::transaction(function () use ($name, $slug, $branchName, $actor): Shop {
            try {
                $shop = Shop::create([
                    'name' => $name,
                    'slug' => $slug,
                    'enabled' => true,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'slug' => 'The slug has already been taken.',
                ]);
            }

            $this->tenantContext->run($shop->id, function () use ($shop, $branchName, $actor): void {
                ShopSettings::create([
                    'shop_id' => $shop->id,
                    'brand_color' => '#0F766E',
                    'collection_sms_enabled' => true,
                    'revision' => 1,
                ]);

                $branch = Branch::create([
                    'shop_id' => $shop->id,
                    'name' => $branchName,
                    'active' => true,
                ]);

                foreach (DefaultRepairStatuses::STATUSES as $status) {
                    RepairStatus::create([
                        'shop_id' => $shop->id,
                        ...$status,
                    ]);
                }

                $this->auditLogger->record(
                    action: 'shop.provisioned',
                    shop: $shop,
                    branch: $branch,
                    actor: $actor,
                    targetType: 'shop',
                    targetId: $shop->id,
                    changedFields: ['name', 'slug', 'settings', 'branch', 'statuses'],
                    summary: 'Provisioned shop with its first branch and default statuses.',
                );
            });

            return $shop->refresh();
        });
    }
}
