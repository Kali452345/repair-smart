<?php

namespace App\Console\Commands;

use App\Models\RepairUnlock;
use App\Models\Shop;
use App\Tenancy\TenantContext;
use Illuminate\Console\Command;

class PurgeRepairUnlocks extends Command
{
    protected $signature = 'repairs:purge-unlocks';

    protected $description = 'Delete expired repair unlock credentials without reading their values';

    public function handle(TenantContext $tenancy): int
    {
        $count = 0;
        foreach (Shop::query()->select('id')->cursor() as $shop) {
            $count += $tenancy->run($shop->id, fn () => RepairUnlock::where('expires_at', '<=', now())->delete());
        }
        $this->info('Expired unlock records deleted: '.$count);

        return self::SUCCESS;
    }
}
