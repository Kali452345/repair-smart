<?php

/** Extra synthetic records for visual review only; never used by production or the standard suite. */
use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use App\Repairs\ChangeRepairStatus;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.pgsql.database') !== 'repair_smart_test') {
    exit(1);
}
Http::preventStrayRequests();
Queue::fake();
config()->set('services.sms_delivery_enabled', false);
$shop = Shop::query()->where('slug', 'alpha-repairs')->sole();
$actor = User::query()->where('email', 'alpha.owner@example.test')->sole();
$branch = app(TenantContext::class)->run($shop->id, fn () => Branch::query()->where('name', 'Alpha Main')->sole());
$devices = [
    ['phone', 'Apple', 'iPhone 13', ['in_progress', 'testing', 'ready']],
    ['laptop', 'HP', 'EliteBook 840 G8', ['diagnosing', 'awaiting_parts']],
    ['phone', 'Samsung', 'Galaxy A54', ['in_progress']],
    ['laptop', 'Dell', 'Latitude 5420', ['diagnosing']],
    ['laptop', 'Apple', 'MacBook Air M1', ['in_progress', 'testing']],
    ['phone', 'Google', 'Pixel 7', []],
];
foreach ($devices as $index => [$type, $make, $model, $path]) {
    $intake = app(IntakeValidator::class)->validate($shop, $branch, [
        'customer' => ['name' => 'Visual Fixture '.($index + 1), 'phone' => null],
        'device' => ['device_type' => $type, 'make' => $make, 'model' => $model],
        'complaint' => 'Synthetic visual review: device does not power on.',
        'condition_note' => 'Synthetic visual review fixture.', 'sms_opt_in' => false,
    ], $actor);
    $repair = app(CreateRepair::class)->handle($intake, $actor)->repair;
    foreach ($path as $status) {
        $repair = app(ChangeRepairStatus::class)->handle($repair, $status, $repair->version, $actor)->repair;
    }
}
echo "Six additional synthetic repairs created for local visual review.\n";
