<?php

namespace App\Counter;

use App\Models\Branch;
use App\Models\CounterOperation;
use App\Models\Shop;
use App\Models\User;
use App\Tenancy\ShopAccessResolver;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class OperationReceipts
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ShopAccessResolver $accessResolver,
    ) {}

    /**
     * Resolve an exact authorized replay, or return null when the operation ID
     * has not been recorded in this shop.
     *
     * @param  array<string, mixed>  $command
     */
    public function resolve(
        User $actor,
        Shop $shop,
        Branch $branch,
        string $opId,
        string $commandType,
        array $command,
    ): ?CounterOperation {
        $this->assertKeys($opId, $commandType);

        return $this->tenantContext->run($shop->id, function () use (
            $actor,
            $shop,
            $branch,
            $opId,
            $commandType,
            $command,
        ): ?CounterOperation {
            $activeBranch = $this->authorize($actor, $shop, $branch, $commandType);
            $digest = CommandDigest::make($shop->id, $activeBranch->id, $actor->id, $commandType, $command);

            $receipt = CounterOperation::query()
                ->where('shop_id', $shop->id)
                ->where('op_id', $opId)
                ->first();

            if (! $receipt) {
                return null;
            }

            if ($receipt->branch_id !== $activeBranch->id || ! hash_equals($receipt->command_digest, $digest)) {
                throw new OperationIdReusedException($receipt);
            }

            return $receipt;
        });
    }

    /**
     * Record the deterministic success projection for a new operation.
     *
     * @param  array<string, mixed>  $command
     * @param  array<string, mixed>  $result
     */
    public function record(
        User $actor,
        Shop $shop,
        Branch $branch,
        string $opId,
        string $commandType,
        array $command,
        array $result,
        ?string $repairId = null,
    ): CounterOperation {
        $this->assertKeys($opId, $commandType);

        if ($repairId !== null && ! Str::isUuid($repairId)) {
            throw new InvalidArgumentException('The repair ID must be a UUID.');
        }

        return $this->tenantContext->run($shop->id, function () use (
            $actor,
            $shop,
            $branch,
            $opId,
            $commandType,
            $command,
            $result,
            $repairId,
        ): CounterOperation {
            $activeBranch = $this->authorize($actor, $shop, $branch, $commandType);
            $digest = CommandDigest::make($shop->id, $activeBranch->id, $actor->id, $commandType, $command);

            $existing = CounterOperation::query()
                ->where('shop_id', $shop->id)
                ->where('op_id', $opId)
                ->first();

            if ($existing) {
                if ($existing->branch_id !== $activeBranch->id || ! hash_equals($existing->command_digest, $digest)) {
                    throw new OperationIdReusedException($existing);
                }

                return $existing;
            }

            try {
                return DB::transaction(fn () => CounterOperation::create([
                    'shop_id' => $shop->id,
                    'branch_id' => $activeBranch->id,
                    'op_id' => $opId,
                    'actor_user_id' => $actor->id,
                    'command_type' => $commandType,
                    'command_digest' => $digest,
                    'repair_id' => $repairId,
                    'result' => CommandDigest::canonicalize($result),
                    'accepted_at' => now(),
                ]));
            } catch (UniqueConstraintViolationException $exception) {
                $winner = CounterOperation::query()
                    ->where('shop_id', $shop->id)
                    ->where('op_id', $opId)
                    ->first();

                if (! $winner || $winner->branch_id !== $activeBranch->id || ! hash_equals($winner->command_digest, $digest)) {
                    if ($winner) {
                        throw new OperationIdReusedException($winner);
                    }

                    throw $exception;
                }

                return $winner;
            }
        });
    }

    private function authorize(User $actor, Shop $shop, Branch $branch, string $commandType): Branch
    {
        if (! $actor->enabled || ! $shop->enabled || $branch->shop_id !== $shop->id) {
            throw new AuthorizationException('You do not have access to this branch.');
        }

        $activeBranch = Branch::query()
            ->where('shop_id', $shop->id)
            ->whereKey($branch->id)
            ->where('active', true)
            ->first();

        $access = $this->accessResolver->forShop($actor, $shop);

        if (! $activeBranch || ! $access || ! $access->canAccessBranch($activeBranch)) {
            throw new AuthorizationException('You do not have access to this branch.');
        }

        if ($commandType === 'intake' && ! $access->canCreateRepairs()) {
            throw new AuthorizationException('Your role cannot create repairs.');
        }

        return $activeBranch;
    }

    private function assertKeys(string $opId, string $commandType): void
    {
        if (! Str::isUuid($opId)) {
            throw new InvalidArgumentException('The operation ID must be a UUID.');
        }

        if (! preg_match('/^[a-z][a-z0-9_.-]{0,39}$/', $commandType)) {
            throw new InvalidArgumentException('The command type is invalid.');
        }
    }
}
