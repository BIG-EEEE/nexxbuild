<?php

return [

    /*
    |--------------------------------------------------------------------------
    | KMD-Platform base URL
    |--------------------------------------------------------------------------
    |
    | The real licensing authority (a separate application, KMD-Platform)
    | — every licensing API call KMD Agency makes goes to this base URL +
    | one of /licenses/activate, /licenses/validate, /licenses/deactivate.
    |
    | Deliberately no baked-in default here: KMD-Platform's own SDK docs
    | mention "https://app.kmdhub.com/api/v1" as an example, but this repo
    | never confirmed that host is actually live, so shipping it as a
    | silent default would let KMD Agency try to phone home to an address
    | nobody verified exists. Blank reads as "licensing not configured" —
    | an honest empty state, not a guess.
    |
    */
    'platform_url' => env('LICENSE_PLATFORM_URL'),

    /*
    |--------------------------------------------------------------------------
    | Product slug
    |--------------------------------------------------------------------------
    |
    | Must match a real Product row's `slug` on KMD-Platform. KMD-Platform
    | has no such product seeded by default — one must be created there
    | (via its own admin) before activation can succeed. See the M15
    | build report's "Prerequisites" section.
    |
    */
    'product_slug' => env('LICENSE_PRODUCT_SLUG', 'kmd-agency'),

    /*
    |--------------------------------------------------------------------------
    | Request timeout
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('LICENSE_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Validation cadence & offline grace period
    |--------------------------------------------------------------------------
    |
    | KMD-Platform's API defines no client-side check-in policy of its own
    | (audited: no documented interval or grace period exists there) — these
    | two numbers are KMD Agency's own choice, not a value read from the
    | licensing platform. `validation_interval_hours` paces the scheduled
    | `license:validate` command; `stale_after_days` is how long a
    | previously-valid cached result is still treated as "licensed" while
    | KMD-Platform is unreachable, before the UI starts saying so — the
    | license is never treated as invalid just because the network is down.
    |
    */
    'validation_interval_hours' => (int) env('LICENSE_VALIDATION_INTERVAL_HOURS', 12),

    'stale_after_days' => (int) env('LICENSE_STALE_AFTER_DAYS', 7),

];
