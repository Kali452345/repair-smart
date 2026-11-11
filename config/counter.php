<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Counter release descriptor
    |--------------------------------------------------------------------------
    |
    | Optional override for tests/tools. The controller falls back to the
    | build artifact when this is null.
    |
    */

    'release_path' => env('COUNTER_RELEASE_PATH'),

    /*
    |--------------------------------------------------------------------------
    | Counter API rate limits
    |--------------------------------------------------------------------------
    |
    | Per-IP/per-minute limits. The isolated E2E server raises these only for
    | its own process so repeated browser flows do not collide with throttles.
    |
    */

    'rate_limits' => [
        'session' => (int) env('COUNTER_RATE_LIMIT_SESSION', 60),
        'bootstrap' => (int) env('COUNTER_RATE_LIMIT_BOOTSTRAP', 120),
        'changes' => (int) env('COUNTER_RATE_LIMIT_CHANGES', 120),
        'repair' => (int) env('COUNTER_RATE_LIMIT_REPAIR', 120),
        'tracking-link' => (int) env('COUNTER_RATE_LIMIT_TRACKING_LINK', 60),
        'lookup' => (int) env('COUNTER_RATE_LIMIT_LOOKUP', 60),
        'config' => (int) env('COUNTER_RATE_LIMIT_CONFIG', 120),
        'catalog' => (int) env('COUNTER_RATE_LIMIT_CATALOG', 120),
        'commands' => (int) env('COUNTER_RATE_LIMIT_COMMANDS', 120),
    ],

];
