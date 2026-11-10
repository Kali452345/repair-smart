<?php

namespace App\Counter;

use RuntimeException;

final class CursorResetRequiredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The cursor is outside the retained change feed.');
    }
}
