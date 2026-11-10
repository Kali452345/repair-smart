<?php

namespace App\Shops;

use App\Audit\AuditLogger;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

final class BrandingManager
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly AuditLogger $auditLogger,
        private readonly LogoProcessor $logoProcessor,
    ) {}

    public function update(
        Shop $shop,
        string $name,
        string $brandColor,
        ?UploadedFile $logo = null,
        ?User $actor = null,
    ): ShopSettings {
        $name = trim($name);
        $brandColor = strtoupper(trim($brandColor));

        Validator::make(
            ['name' => $name, 'brand_color' => $brandColor],
            [
                'name' => ['required', 'string', 'max:80'],
                'brand_color' => ['required', 'string', 'regex:/^#[0-9A-F]{6}$/'],
            ],
        )->validate();

        $processed = $logo ? $this->logoProcessor->process($logo, $shop) : null;

        try {
            $result = DB::transaction(function () use ($shop, $name, $brandColor, $processed, $actor): array {
                return $this->tenantContext->run($shop->id, function () use ($shop, $name, $brandColor, $processed, $actor): array {
                    $settings = ShopSettings::query()
                        ->where('shop_id', $shop->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $oldLogoPath = $settings->logo_path;

                    $shop->name = $name;
                    $shop->save();

                    $settings->brand_color = $brandColor;
                    $settings->revision++;

                    if ($processed) {
                        $settings->logo_digest = $processed->digest;
                        $settings->logo_path = $processed->path;
                    }

                    $settings->save();

                    $this->auditLogger->record(
                        action: 'shop.branding.updated',
                        shop: $shop,
                        actor: $actor,
                        targetType: 'shop',
                        targetId: $shop->id,
                        changedFields: array_values(array_filter([
                            'name',
                            'brand_color',
                            $processed ? 'logo' : null,
                            'revision',
                        ])),
                        summary: 'Updated shop branding.',
                    );

                    return ['settings' => $settings, 'old_logo_path' => $oldLogoPath];
                });
            });
        } catch (Throwable $exception) {
            if ($processed) {
                Storage::disk('public')->delete($processed->path);
            }

            throw $exception;
        }

        if ($processed
            && $result['old_logo_path']
            && $result['settings']->logo_path !== $result['old_logo_path']) {
            Storage::disk('public')->delete($result['old_logo_path']);
        }

        return $result['settings'];
    }
}
