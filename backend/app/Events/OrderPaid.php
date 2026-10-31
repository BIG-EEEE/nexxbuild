<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired exactly once per order the moment its payment is verified paid
 * (M11 §21) — no listeners exist yet on purpose. This is the integration
 * point a later milestone (customer email/SMS receipts, etc.) hooks into
 * instead of that milestone reaching back into checkout/webhook code.
 */
class OrderPaid
{
    use Dispatchable;

    public function __construct(public readonly Order $order) {}
}
