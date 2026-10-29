<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * The provider-agnostic boundary checkout/webhook code talks to (M11
 * §16) — Paystack and Stripe are the implementations today, but nothing
 * outside this interface knows the specifics of either. Adding another
 * provider later means adding a class here, not touching
 * CheckoutController/webhook controllers.
 */
interface PaymentGateway
{
    /**
     * Start a payment attempt for an order and return where to send the
     * customer to complete it.
     */
    public function initialize(Order $order, string $callbackUrl): PaymentInitResult;

    /**
     * Ask the provider directly whether a reference actually succeeded —
     * the only thing that is ever allowed to mark a payment paid (M11
     * §18/§29). Never trust the callback query string alone.
     */
    public function verify(string $reference): PaymentVerifyResult;

    /**
     * Confirm an inbound webhook actually came from the provider before
     * any of its contents are trusted (M11 §19).
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool;
}
