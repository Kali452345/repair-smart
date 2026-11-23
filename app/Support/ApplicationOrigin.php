<?php

namespace App\Support;

use LogicException;

final class ApplicationOrigin
{
    public static function get(): string
    {
        $origin = rtrim((string) config('app.url'), '/');
        $parts = parse_url($origin);
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || blank($parts['host'] ?? null) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment']) || filled($parts['path'] ?? null)) {
            throw new LogicException('APP_URL must be an absolute HTTP(S) origin.');
        }

        return $origin;
    }
}
