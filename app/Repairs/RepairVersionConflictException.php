<?php

namespace App\Repairs;

use RuntimeException;

final class RepairVersionConflictException extends RuntimeException
{
    public function __construct(
        public readonly int $currentVersion,
        public readonly string $currentStatus,
    ) {
        parent::__construct('The repair version does not match the expected version.');
    }
}
