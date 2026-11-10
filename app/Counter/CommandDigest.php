<?php

namespace App\Counter;

use JsonException;

final class CommandDigest
{
    /**
     * Build a stable digest from the route scope, actor, command type, and
     * validated command payload. Associative keys are sorted recursively;
     * list order is preserved because it can be meaningful.
     *
     * @param  array<string, mixed>  $command
     */
    public static function make(
        string $shopId,
        string $branchId,
        int $actorId,
        string $commandType,
        array $command,
    ): string {
        try {
            $encoded = json_encode(
                [
                    'shop_id' => $shopId,
                    'branch_id' => $branchId,
                    'actor_id' => $actorId,
                    'command_type' => $commandType,
                    'command' => self::canonicalize($command),
                ],
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $exception) {
            throw new \InvalidArgumentException('The command payload could not be canonicalized.', previous: $exception);
        }

        return hash('sha256', $encoded);
    }

    public static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        foreach ($value as $key => $item) {
            $value[$key] = self::canonicalize($item);
        }

        return $value;
    }
}
