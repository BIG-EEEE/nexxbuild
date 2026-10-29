<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout — the hosted-page equivalent of PaystackGateway (M11
 * §16 pattern, extended for the multi-provider follow-up). Server-side
 * Checkout Session creation + retrieval only, never Stripe.js/Elements,
 * so no key of any kind needs to reach the browser here either.
 */
class StripeGateway implements PaymentGateway
{
    private const BASE_URL = 'https://api.stripe.com/v1';

    public function __construct(private readonly PaymentSetting $settings) {}

    public function initialize(Order $order, string $callbackUrl): PaymentInitResult
    {
        try {
            $response = Http::asForm()
                ->withToken($this->secretKey())
                ->baseUrl(self::BASE_URL)
                ->post('/checkout/sessions', [
                    'mode' => 'payment',
                    'customer_email' => $order->customer_email,
                    'client_reference_id' => $order->order_number,
                    'success_url' => $callbackUrl.'?reference={CHECKOUT_SESSION_ID}',
                    'cancel_url' => $callbackUrl.'?reference={CHECKOUT_SESSION_ID}',
                    'metadata' => ['order_number' => $order->order_number],
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => strtolower($order->currency),
                            'unit_amount' => (int) round(((float) $order->total) * 100),
                            'product_data' => [
                                'name' => "Order {$order->order_number}",
                            ],
                        ],
                    ]],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Stripe initialize unreachable', ['order' => $order->order_number, 'message' => $e->getMessage()]);

            return new PaymentInitResult(successful: false, error: 'Payment initialization failed.');
        }

        if (! $response->successful()) {
            Log::warning('Stripe initialize failed', ['order' => $order->order_number, 'body' => $response->body()]);

            return new PaymentInitResult(successful: false, error: $response->json('error.message', 'Payment initialization failed.'));
        }

        return new PaymentInitResult(
            successful: true,
            authorizationUrl: $response->json('url'),
            reference: $response->json('id'),
        );
    }

    public function verify(string $reference): PaymentVerifyResult
    {
        try {
            $response = Http::withToken($this->secretKey())
                ->baseUrl(self::BASE_URL)
                ->get("/checkout/sessions/{$reference}");
        } catch (ConnectionException $e) {
            Log::warning('Stripe verify unreachable', ['reference' => $reference, 'message' => $e->getMessage()]);

            // Unknown, not failed — see PaystackGateway::verify for the
            // same reasoning: an unreachable provider doesn't mean the
            // charge didn't happen.
            return new PaymentVerifyResult(status: PaymentStatus::Pending, rawPayload: []);
        }

        $payload = $response->json() ?? [];

        if (! $response->successful()) {
            return new PaymentVerifyResult(status: PaymentStatus::Failed, rawPayload: $payload);
        }

        $status = match (true) {
            ($payload['payment_status'] ?? null) === 'paid' => PaymentStatus::Paid,
            ($payload['status'] ?? null) === 'expired' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };

        return new PaymentVerifyResult(
            status: $status,
            amount: isset($payload['amount_total']) ? (string) ($payload['amount_total'] / 100) : null,
            currency: isset($payload['currency']) ? strtoupper($payload['currency']) : null,
            rawPayload: $payload,
        );
    }

    /**
     * Stripe's signature header looks like `t=<timestamp>,v1=<hex hmac>`
     * — the HMAC covers `"{timestamp}.{rawBody}"`, not the body alone, so
     * the header has to be parsed apart first (M11 §19 pattern, Stripe's
     * own scheme rather than Paystack's simpler single-value signature).
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if (! $this->webhookSecret()) {
            return false;
        }

        $parts = [];
        foreach (explode(',', $signature) as $pair) {
            [$key, $value] = array_pad(explode('=', $pair, 2), 2, null);
            if ($key !== null && $value !== null) {
                $parts[$key] = $value;
            }
        }

        if (! isset($parts['t'], $parts['v1'])) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$parts['t']}.{$payload}", $this->webhookSecret());

        return hash_equals($expected, $parts['v1']);
    }

    private function secretKey(): string
    {
        return (string) $this->settings->secret_key;
    }

    private function webhookSecret(): string
    {
        return (string) $this->settings->webhook_secret;
    }
}
