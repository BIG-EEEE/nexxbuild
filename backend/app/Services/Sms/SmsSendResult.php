<?php

namespace App\Services\Sms;

use App\Services\Licensing\LicenseApiResult;

/**
 * Mirrors {@see LicenseApiResult}'s
 * shape/reasoning -- a distinct "the provider rejected it" vs. "we
 * couldn't reach the provider at all" outcome, and a message that's
 * always safe to show an admin (never the raw provider response body,
 * which could echo back request details).
 */
final readonly class SmsSendResult
{
    public function __construct(
        public bool $ok,
        public bool $networkError = false,
        public ?int $statusCode = null,
        public ?string $message = null,
    ) {}

    public static function success(?int $statusCode = null): self
    {
        return new self(ok: true, statusCode: $statusCode, message: 'Sent.');
    }

    public static function networkError(string $message): self
    {
        return new self(ok: false, networkError: true, message: $message);
    }

    public static function fail(?int $statusCode, string $message): self
    {
        return new self(ok: false, statusCode: $statusCode, message: $message);
    }
}
