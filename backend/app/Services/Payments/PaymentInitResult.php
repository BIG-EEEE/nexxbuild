<?php

namespace App\Services\Payments;

final class PaymentInitResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $authorizationUrl = null,
        public readonly ?string $reference = null,
        public readonly ?string $error = null,
    ) {}
}
