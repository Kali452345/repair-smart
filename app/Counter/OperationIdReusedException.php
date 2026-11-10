<?php

namespace App\Counter;

use App\Models\CounterOperation;
use RuntimeException;

final class OperationIdReusedException extends RuntimeException
{
    public function __construct(
        public readonly CounterOperation $receipt,
    ) {
        parent::__construct('The operation ID was already used by a different command.');
    }
}
