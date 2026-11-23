<?php

namespace App\Tenancy;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Throwable;

/**
 * Runs tenant work inside one PostgreSQL transaction with a transaction-local
 * shop setting. All tenant queries must use the default database connection
 * while the callback runs; do not switch connections inside the callback.
 */
final class TenantContext
{
    private ?string $shopId = null;

    /**
     * Run the callback with the given shop as the transaction-scoped context.
     *
     * Re-entering with the same shop reuses the active context. A different
     * shop is rejected so two shops cannot share one transaction by accident.
     *
     * @template TReturn
     *
     * @param  Closure(self): TReturn  $callback
     * @return TReturn
     */
    public function run(string $shopId, Closure $callback): mixed
    {
        if (! Str::isUuid($shopId)) {
            throw new InvalidArgumentException('The tenant shop ID must be a UUID.');
        }

        if ($this->shopId !== null) {
            if (! hash_equals($this->shopId, $shopId)) {
                throw new LogicException('A tenant transaction cannot switch shops.');
            }

            return $callback($this);
        }

        $connection = DB::connection();

        try {
            return $connection->transaction(function () use ($connection, $shopId, $callback) {
                $this->shopId = $shopId;

                try {
                    // The third argument makes the setting transaction-local. The
                    // setting is reverted on commit, rollback, or savepoint release.
                    $connection->selectOne(
                        "select set_config('app.shop_id', ?, true)",
                        [$shopId],
                    );

                    return $callback($this);
                } finally {
                    $this->shopId = null;
                }
            });
        } finally {
            $this->shopId = null;

            // A test or job may already hold an outer transaction. In that
            // case the setting survives the inner savepoint release, so clear
            // it before leaving the outer transaction.
            if ($connection->transactionLevel() > 0) {
                try {
                    $connection->selectOne("select set_config('app.shop_id', '', true)");
                } catch (Throwable) {
                    // The connection may already be unusable. The transaction
                    // rollback path still prevents the setting from surviving.
                }
            }
        }
    }

    public function shopId(): ?string
    {
        return $this->shopId;
    }

    public function hasShop(): bool
    {
        return $this->shopId !== null;
    }

    public function requireShopId(): string
    {
        return $this->shopId ?? throw new LogicException('No tenant shop is active.');
    }
}
