<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Update checking
    |--------------------------------------------------------------------------
    |
    | How often the scheduled `updates:check` command asks KMD-Platform for
    | a newer release. This only ever CHECKS — installing an update is
    | always an explicit Super Admin action, never automatic.
    |
    | Deliberately its own file rather than living in config/licensing.php:
    | update cadence/channel settings are a different concern from
    | licensing's own validation-interval settings. The platform host and
    | product slug are NOT duplicated here — UpdateClient reads
    | config('licensing.platform_url')/config('licensing.product_slug')
    | directly, since it's the same KMD-Platform host and same product;
    | keeping those two values in one place avoids them drifting apart.
    |
    */

    'check_interval_hours' => (int) env('UPDATE_CHECK_INTERVAL_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Release channel
    |--------------------------------------------------------------------------
    |
    | Which KMD-Platform release channel this installation tracks. Not
    | exposed as an arbitrary free-text Super Admin setting -- that would
    | undermine the commercial licensing architecture (a customer could
    | point themselves at a channel their license was never entitled to,
    | though KMD-Platform's own channel-access check is the real
    | enforcement boundary either way). 'stable' is the only channel a
    | real customer installation should ever run.
    |
    */

    'channel' => env('UPDATE_CHANNEL', 'stable'),

];
