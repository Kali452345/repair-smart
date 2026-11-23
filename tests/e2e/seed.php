<?php

/**
 * Seed deterministic browser-test fixtures into the isolated test database.
 * This script refuses to run against a database whose name does not end in
 * `_test`, so `npm run test:e2e` cannot wipe a development database.
 */

use App\Catalog\CatalogImageProcessor;
use App\Enums\MembershipRole;
use App\Models\DeviceCatalogEntry;
use App\Models\MembershipBranchGrant;
use App\Models\RepairStatus;
use App\Models\ShopMembership;
use App\Models\User;
use App\Repairs\CreateRepair;
use App\Repairs\IntakeValidator;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Support\TenantFixtures;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.pgsql.database');

if (! str_ends_with($database, '_test')) {
    fwrite(STDERR, "Refusing to seed E2E fixtures into [{$database}]. The database name must end in _test.\n");
    exit(1);
}

$password = Str::password(24);
$fixtures = TenantFixtures::create();

foreach ($fixtures->users as $user) {
    $user->forceFill([
        'password' => Hash::make($password),
        'email_verified_at' => now(),
        'enabled' => true,
    ])->save();
}

app(TenantContext::class)->run($fixtures->shop('alpha')->id, function (): void {
    RepairStatus::query()
        ->where('key', 'diagnosing')
        ->update([
            'staff_label' => 'Under Diagnosis — awaiting technician inspection and customer approval',
        ]);
});

$owner = $fixtures->user('alpha_owner');
$technician = User::factory()->create(['name' => 'Alpha Technician', 'email' => 'technician@example.test', 'password' => $password, 'enabled' => true, 'email_verified_at' => now()]);
$technicianMembership = ShopMembership::create(['shop_id' => $fixtures->shop('alpha')->id, 'user_id' => $technician->id, 'role' => MembershipRole::Technician, 'enabled' => true]);
MembershipBranchGrant::create(['shop_id' => $fixtures->shop('alpha')->id, 'membership_id' => $technicianMembership->id, 'branch_id' => $fixtures->branch('alpha_main')->id, 'enabled' => true]);
$intake = app(IntakeValidator::class)->validate(
    shop: $fixtures->shop('alpha'),
    branch: $fixtures->branch('alpha_main'),
    input: [
        'customer' => ['name' => 'Seeded Queue Customer', 'phone' => '0240000001'],
        'device' => [
            'device_type' => 'phone',
            'make' => 'Example',
            'model' => 'Seeded Demo',
            'lock_state' => 'unknown',
        ],
        'complaint' => 'Seeded queue repair',
        'condition_note' => null,
        'sms_opt_in' => false,
    ],
    actor: $owner,
);

app(CreateRepair::class)->handle($intake, $owner);

$metadata = [
    'password' => $password,
    'shop' => $fixtures->shop('alpha')->slug,
    'beta_shop' => $fixtures->shop('beta')->slug,
    'alpha_main' => $fixtures->branch('alpha_main')->id,
    'alpha_annex' => $fixtures->branch('alpha_annex')->id,
    'beta_main' => $fixtures->branch('beta_main')->id,
    'owner' => $fixtures->user('alpha_owner')->email,
    'technician' => $technician->email,
    'beta_owner' => $fixtures->user('beta_owner')->email,
    'main_desk' => $fixtures->user('alpha_main_desk')->email,
    'multi_shop_desk' => $fixtures->user('multi_shop_desk')->email,
];

$catalog = DeviceCatalogEntry::query()->create([
    'slug' => 'seeded-catalog-phone',
    'device_type' => 'phone',
    'make' => 'Example',
    'model' => 'Seeded Catalog Phone',
    'variant' => '128 GB',
    'aliases' => ['Seeded Catalog'],
    'key_specs' => ['display' => '6.1 in', 'battery' => '4000 mAh'],
    'status' => DeviceCatalogEntry::STATUS_DRAFT,
    'source' => 'Synthetic E2E fixture',
    'verified_at' => now(),
]);
$imagePath = sys_get_temp_dir().'/repair-smart-catalog-'.Str::uuid7()->toString().'.png';
$image = imagecreatetruecolor(600, 600);
imagefill($image, 0, 0, imagecolorallocate($image, 240, 253, 250));
imagefilledrectangle($image, 180, 90, 420, 510, imagecolorallocate($image, 15, 118, 110));
imagepng($image, $imagePath);
imagedestroy($image);
app(CatalogImageProcessor::class)->store(
    file: new UploadedFile($imagePath, 'seeded-catalog-phone.png', 'image/png', null, true),
    entry: $catalog,
    kind: 'product',
    altText: 'Seeded Catalog Phone front view',
    attribution: 'Synthetic E2E fixture',
    license: 'shop-owned',
    sourceUrl: null,
);
@unlink($imagePath);
$catalog->update(['status' => DeviceCatalogEntry::STATUS_PUBLISHED]);

$references = json_decode(file_get_contents(__DIR__.'/../../database/catalog/phone-focus/catalog.json'), true, flags: JSON_THROW_ON_ERROR);
$camon = collect($references['entries'])->firstWhere('slug', 'tecno-camon-17');
DeviceCatalogEntry::create([
    'slug' => $camon['slug'], 'device_type' => $camon['device_type'], 'make' => $camon['make'], 'model' => $camon['model'],
    'aliases' => $camon['aliases'], 'key_specs' => $camon['key_specs'], 'source' => $camon['source'],
    'verified_at' => $camon['verified_at'], 'status' => DeviceCatalogEntry::STATUS_PUBLISHED,
]);

// Synthetic reference rows only in the guarded browser-test database. More
// than 50 records prove that online search/paging can reach the whole catalog.
foreach (range(1, 55) as $number) {
    DeviceCatalogEntry::create([
        'slug' => 'e2e-infinix-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
        'device_type' => 'phone',
        'make' => 'Infinix',
        'model' => sprintf('E2E Review %03d', $number),
        'aliases' => ['TESTCODE'.$number],
        'status' => DeviceCatalogEntry::STATUS_PUBLISHED,
        'source' => 'Synthetic E2E fixture',
        'verified_at' => now(),
    ]);
}

$path = __DIR__.'/../../storage/framework/testing/e2e-fixtures.json';

if (! is_dir(dirname($path))) {
    mkdir(dirname($path), 0777, true);
}

file_put_contents($path, json_encode($metadata, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

echo "E2E fixtures seeded into {$database}.\n";
