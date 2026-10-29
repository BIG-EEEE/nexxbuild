<?php

namespace App\Services\Licensing;

/**
 * The normalized outcome of any call to KMD-Platform's licensing API
 * (activate/validate/deactivate) — mirrors the shape KMD-Platform's own
 * `LicenseValidationResult::toArray()` returns (see the M15 audit), plus
 * one field their API has no concept of: `networkError`. That distinction
 * — "the server said no" vs. "we couldn't reach the server at all" — is
 * the whole point of this type existing rather than callers reading
 * `LicenseClient`'s raw `Http::` response directly.
 */
final readonly class LicenseApiResult
{
    public function __construct(
        public bool $valid,
        public bool $networkError = false,
        public ?string $code = null,
        public ?string $message = null,
        public ?string $type = null,
        public ?string $status = null,
        public ?string $domain = null,
        public ?string $expiresAt = null,
        public ?string $supportExpiresAt = null,
        public bool $supportExpired = false,
        public ?int $activationsUsed = null,
        public ?int $activationsLimit = null,
    ) {}

    public static function networkError(string $message): self
    {
        return new self(valid: false, networkError: true, code: 'network_error', message: $message);
    }

    public static function fail(string $code, string $message): self
    {
        return new self(valid: false, code: $code, message: $message);
    }
}
