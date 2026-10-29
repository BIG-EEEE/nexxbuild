<?php

namespace App\Http\Controllers\Public;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Commerce\OrderService;
use App\Services\Payments\PaymentGatewayFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Stripe's half of the authoritative confirmation channel (M11 §18/§19,
 * mirrors PaystackWebhookController exactly) — the browser callback is
 * only a UX convenience; this is what actually marks an order paid in
 * production, since Stripe calls it server-to-server regardless of
 * whether the customer's browser ever returns.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, OrderService $orders): Response
    {
        $signature = (string) $request->header('stripe-signature');
        // Always Stripe's own gateway/secret, never "whichever provider
        // is active now" — see PaystackWebhookController for the same
        // reasoning.
        $gateway = PaymentGatewayFactory::forProvider('stripe');

        if (! $gateway->verifyWebhookSignature($request->getContent(), $signature)) {
            Log::warning('Stripe webhook rejected: bad signature.');

            return response('Invalid signature', 400);
        }

        $event = $request->input('type');
        $reference = $request->input('data.object.id');

        if ($event !== 'checkout.session.completed' || ! $reference) {
            // Every other event type is acknowledged and ignored — this
            // integration only cares about completed-checkout confirmation.
            return response('OK');
        }

        $payment = Payment::query()->where('reference', $reference)->first();

        if (! $payment) {
            Log::warning('Stripe webhook: unknown payment reference.', ['reference' => $reference]);

            return response('OK');
        }

        // Re-verify against the provider directly rather than trusting the
        // webhook body's own status field (M11 §29) — the signature check
        // above proves the request came from Stripe, not that the payload
        // wasn't for a different, earlier state of this session.
        $result = $gateway->verify($reference);

        if ($result->status === PaymentStatus::Paid) {
            $orders->markPaid($payment->order, $payment);
        } elseif ($result->status === PaymentStatus::Failed) {
            $orders->markFailed($payment->order, $payment);
        }

        return response('OK');
    }
}
