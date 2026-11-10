<?php

use App\Shops\DefaultRepairStatuses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $shopIds = DB::table('shops')->pluck('id');

        foreach ($shopIds as $shopId) {
            DB::transaction(function () use ($shopId): void {
                DB::selectOne(
                    "select set_config('app.shop_id', ?, true)",
                    [$shopId],
                );

                foreach (DefaultRepairStatuses::STATUSES as $status) {
                    DB::table('repair_statuses')->insertOrIgnore([
                        'id' => (string) Str::uuid7(),
                        'shop_id' => $shopId,
                        ...$status,
                        'active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Existing status dictionaries are retained; removing them would break
        // historical repairs and events.
    }
};
