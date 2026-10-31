<?php

namespace App\Services\Updates;

use App\Services\Licensing\LicenseApiResult;

/**
 * Mirrors {@see LicenseApiResult}'s shape and
 * reasoning exactly -- same networkError-vs-hard-failure distinction, for
 * the same reason: "the update server said no" and "we couldn't reach it
 * at all" must never be conflated into one generic failure state.
 */
final readonly class UpdateApiResult
{
    public function __construct(
        public bool $ok,
        public bool $networkError = false,
        public ?string $code = null,
        public ?string $message = null,
        public ?string $newVersion = null,
        public bool $updateAvailable = false,
        public ?string $downloadUrl = null,
        public ?string $checksumSha256 = null,
        public ?int $filesizeBytes = null,
        public ?string $changelog = null,
        public ?string $minPhpVersion = null,
        public ?string $lastUpdated = null,
    ) {}

    public static function networkError(string $message): self
    {
        return new self(ok: false, networkError: true, code: 'network_error', message: $message);
    }

    public static function fail(string $code, string $message): self
    {
        return new self(ok: false, code: $code, message: $message);
    }
}
