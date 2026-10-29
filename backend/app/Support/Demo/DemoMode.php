<?php

namespace App\Support\Demo;

/**
 * The single source of truth for "is this installation the public
 * CodeCanyon demo". Every demo-aware check in the app — the restriction
 * middleware, license-page masking, the payment bypass — reads through
 * here rather than re-reading config('demo.enabled') or (worse) checking
 * the request domain, so there is exactly one place that could ever be
 * wrong.
 */
class DemoMode
{
    public static function enabled(): bool
    {
        return (bool) config('demo.enabled');
    }
}
