<?php

/** Local synthetic restore drill only. No records, identifiers or keys are printed. */
use App\Models\CatalogImage;
use App\Models\RepairTrackingToken;
use App\Models\Shop;
use App\Models\ShopSettings;
use App\Models\SmsOutboxMessage;
use App\Operations\DatabaseSafety;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $database = (string) config('database.connections.pgsql.database');
    if ($database !== 'repair_smart_test' && ! preg_match('/^repair_smart_restore_[a-f0-9]{12}$/D', $database)) {
        throw new RuntimeException('Not a disposable drill database.');
    }
    config()->set(['services.sms_delivery_enabled' => false, 'mail.default' => 'array']);
    Http::preventStrayRequests();
    if (getenv('RESTORE_OBJECT_ROOT')) {
        foreach (['public', 'local'] as $disk) {
            config()->set("filesystems.disks.{$disk}.root", getenv('RESTORE_OBJECT_ROOT').'/'.($disk === 'local' ? 'private' : 'public'));
            Storage::forgetDisk($disk);
        }
    }
    if (in_array(false, array_column(app(DatabaseSafety::class)->checks(), 'passed'), true)) {
        throw new RuntimeException('Runtime or RLS safety check failed.');
    }
    if (DB::selectOne('select current_database() as name')->name !== $database) {
        throw new RuntimeException('Connected database differs from the isolated target.');
    }
    foreach (DatabaseSafety::TENANT_TABLES as $table) {
        if (DB::table($table)->exists()) {
            throw new RuntimeException('Tenant rows visible without context.');
        }
    }
    $totals = array_fill_keys(['shops', 'repairs', 'events', 'tracking_tokens', 'sms', 'pending_sms', 'logos', 'catalog_files'], 0);
    foreach (Shop::query()->orderBy('id')->get() as $shop) {
        $totals['shops']++;
        app(TenantContext::class)->run($shop->id, function () use (&$totals, $shop): void {
            $totals['repairs'] += DB::table('repairs')->count();
            $totals['events'] += DB::table('repair_status_events')->count();
            $badEvents = DB::table('repair_status_events as e')->join('repairs as r', 'r.id', '=', 'e.repair_id')
                ->whereColumn('r.shop_id', '!=', 'e.shop_id')->exists();
            $missingLatest = DB::table('repairs as r')->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('repair_status_events as e')->whereColumn('e.repair_id', 'r.id')
                    ->whereColumn('e.repair_version', 'r.version')->whereColumn('e.to_status', 'r.status_key');
            })->exists();
            if ($missingLatest || $badEvents || DB::table('repairs')->where('shop_id', '!=', $shop->id)->exists()) {
                throw new RuntimeException('Tenant ownership mismatch.');
            }
            foreach (RepairTrackingToken::query()->cursor() as $token) {
                if (! hash_equals($token->token_digest, hash('sha256', Crypt::decryptString($token->token_ciphertext)))) {
                    throw new RuntimeException('Tracking key/digest mismatch.');
                }
                $totals['tracking_tokens']++;
            }
            foreach (SmsOutboxMessage::query()->cursor() as $message) {
                if (! is_array($message->payload)) {
                    throw new RuntimeException('Encrypted payload could not be restored.');
                }
                // Force recipient decryption too, including nullable suppressed recipients.
                $recipient = $message->recipient;
                if ($recipient !== null && ! is_string($recipient)) {
                    throw new RuntimeException('Encrypted recipient could not be restored.');
                }
                $totals['sms']++;
                $totals['pending_sms'] += in_array($message->state->value, ['pending', 'retry_wait'], true) ? 1 : 0;
            }
            foreach (ShopSettings::query()->whereNotNull('logo_path')->get() as $settings) {
                if (! Storage::disk('public')->exists($settings->logo_path)) {
                    throw new RuntimeException('Restored logo is missing.');
                }
                $totals['logos']++;
            }
        });
    }
    foreach (CatalogImage::query()->whereNull('taken_down_at')->get() as $image) {
        $files = [['disk' => $image->disk, 'path' => $image->path], ...array_values($image->derivatives ?? [])];
        foreach ($files as $file) {
            if (! Storage::disk($file['disk'])->exists($file['path'])) {
                throw new RuntimeException('Restored catalog file is missing.');
            }
            $totals['catalog_files']++;
        }
    }
    if ($totals['shops'] < 2 || $totals['repairs'] < 1 || $totals['tracking_tokens'] < 1 || $totals['pending_sms'] < 1 || $totals['logos'] < 1) {
        throw new RuntimeException('Drill needs two shops, a repair, tracking ciphertext, pending SMS and a logo.');
    }
    echo json_encode($totals, JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable) {
    // Failure messages or traces can include secrets or customer fields. Keep output bounded.
    fwrite(STDERR, "Restore verification failed. Inspect the isolated fixture setup privately.\n");
    exit(1);
}
