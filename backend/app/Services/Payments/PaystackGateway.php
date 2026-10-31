<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * A thin wrapper around Paystack's REST API — server-side transaction
 * initialize + verify (M11 §16/§18), never the client-side Inline.js
 * widget, so no key of any kind needs to reach the browser and the
 * customer is redirected to Paystack's own hosted checkout page instead.
 */
class PaystackGateway implements PaymentGateway
{
    private const BASE_URL = 'https://api.paystack.co';

    public function __construct(private readonly PaymentSetting $settings) {}

    public function initialize(Order $order, string $callbackUrl): PaymentInitResult
    {
        try {
            $response = Http::withToken($this->secretKey())
                ->baseUrl(self::BASE_URL)
                ->post('/transaction/initialize', [
                    'email' => $order->customer_email,
                    // Paystack expects the smallest currency unit (pesewas/kobo/cents).
                    'amount' => (int) round(((float) $order->total) * 100),
                    'currency' => $order->currency,
                    'reference' => $order->order_number.'-'.uniqid(),
                    'callback_url' => $callbackUrl,
                    'metadata' => ['order_number' => $order->order_number],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Paystack initialize unreachable', ['order' => $order->order_number, 'message' => $e->getMessage()]);

            return new PaymentInitResult(successful: false, error: 'Payment initialization failed.');
        }

        if (! $response->successful() || ! $response->json('status')) {
            Log::warning('Paystack initialize failed', ['order' => $order->order_number, 'body' => $response->body()]);

            return new PaymentInitResult(successful: false, error: $response->json('message', 'Payment initialization failed.'));
        }

        return new PaymentInitResult(
            successful: true,
            authorizationUrl: $response->json('data.authorization_url'),
            reference: $response->json('data.reference'),
        );
    }

    public function verify(string $reference): PaymentVerifyResult
    {
        try {
            $response = Http::withToken($this->secretKey())
                ->baseUrl(self::BASE_URL)
                ->get("/transaction/verify/{$reference}");
        } catch (ConnectionException $e) {
            Log::warning('Paystack verify unreachable', ['reference' => $reference, 'message' => $e->getMessage()]);

            // Unknown, not failed — Paystack being unreachable right now
            // doesn't mean the charge didn't happen. Leaving this Pending
            // lets the authoritative webhook (or a later retry) resolve it
            // correctly instead of wrongly failing a possibly-successful
            // payment.
            return new PaymentVerifyResult(status: PaymentStatus::Pending, rawPayload: []);
        }

        $payload = $response->json('data', []);

        if (! $response->successful() || ! $response->json('status')) {
            return new PaymentVerifyResult(status: PaymentStatus::Failed, rawPayload: $payload ?? []);
        }

        $status = match ($payload['status'] ?? null) {
            'success' => PaymentStatus::Paid,
            'abandoned', 'failed' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };

        return new PaymentVerifyResult(
            status: $status,
            amount: isset($payload['amount']) ? (string) ($payload['amount'] / 100) : null,
            currency: $payload['currency'] ?? null,
            rawPayload: $payload,
        );
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if (! $this->secretKey()) {
            return false;
        }

        $expected = hash_hmac('sha512', $payload, $this->secretKey());

        return hash_equals($expected, $signature);
    }

    private function secretKey(): string
    {
        return (string) $this->settings->secret_key;
    }
}
