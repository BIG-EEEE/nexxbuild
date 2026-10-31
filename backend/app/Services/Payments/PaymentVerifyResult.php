<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;

final class PaymentVerifyResult
{
    public function __construct(
        public readonly PaymentStatus $status,
        public readonly ?string $amount = null,
        public readonly ?string $currency = null,
        public readonly array $rawPayload = [],
    ) {}
}
