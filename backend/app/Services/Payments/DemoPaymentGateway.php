<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Str;

/**
 * The only gateway PaymentGatewayFactory will ever hand out while
 * DemoMode::enabled() is true (M17.2 — CodeCanyon showcase hardening).
 * No network call, no provider credentials, no real money — `initialize`
 * sends the buyer to a same-app "simulated payment" page instead of a
 * real Paystack/Stripe checkout, and `verify` always reports the demo
 * reference as paid. Order creation, the callback round-trip, and the
 * receipt page are all the genuine article; only the money-moving step
 * is replaced.
 */
class DemoPaymentGateway implements PaymentGateway
{
    public const PROVIDER = 'demo';

    public function initialize(Order $order, string $callbackUrl): PaymentInitResult
    {
        $reference = 'DEMO-'.Str::upper(Str::random(12));

        return new PaymentInitResult(
            successful: true,
            authorizationUrl: route('checkout.demo-pay', ['reference' => $reference]),
            reference: $reference,
        );
    }

    public function verify(string $reference): PaymentVerifyResult
    {
        return new PaymentVerifyResult(
            status: PaymentStatus::Paid,
            rawPayload: ['demo' => true, 'reference' => $reference],
        );
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        // The demo gateway has no real provider sending webhooks — nothing
        // should ever be trusted as an authentic one.
        return false;
    }
}
