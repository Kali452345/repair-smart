<?php

/** Run ONLY after the standard E2E seed has populated repair_smart_test. */
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Models\User;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Shops\LogoProcessor;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.pgsql.database') !== 'repair_smart_test') {
    exit(1);
}
config()->set('services.sms_delivery_enabled', false);
Http::preventStrayRequests();
Queue::fake();
$shop = Shop::query()->where('slug', 'alpha-repairs')->sole();
$owner = User::query()->where('email', 'alpha.owner@example.test')->sole();
$branch = app(TenantContext::class)->run($shop->id, fn () => $shop->branches()->where('name', 'Alpha Main')->sole());
$intake = app(IntakeValidator::class)->validate($shop, $branch, [
    'customer' => ['name' => 'Synthetic Restore Customer', 'phone' => '+233240000001'],
    'device' => ['device_type' => 'phone', 'make' => 'Example', 'model' => 'Restore'],
    'complaint' => 'Synthetic restore check', 'sms_opt_in' => true,
], $owner);
app(CreateRepair::class)->handle($intake, $owner);
$image = imagecreatetruecolor(32, 32);
$path = tempnam(sys_get_temp_dir(), 'restore-logo-');
imagepng($image, $path);
imagedestroy($image);
try {
    $logo = app(LogoProcessor::class)->process(new UploadedFile($path, 'logo.png', 'image/png', null, true), $shop);
    app(TenantContext::class)->run($shop->id, fn () => ShopSettings::query()->where('shop_id', $shop->id)->update([
        'logo_path' => $logo->path, 'logo_digest' => $logo->digest,
    ]));
} finally {
    unlink($path);
}
echo "Synthetic restore fixtures ready; outbound delivery disabled.\n";
