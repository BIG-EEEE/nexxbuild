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
 * The authoritative confirmation channel (M11 §18/§19) — the browser
 * callback (PaymentCallbackController) is only a UX convenience; this is
 * what actually marks an order paid in production, since Paystack calls
 * it server-to-server regardless of whether the customer's browser ever
 * returns. Always responds 200 once the signature check passes, so
 * Paystack doesn't retry-storm a webhook we've already handled.
 */
class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request, OrderService $orders): Response
    {
        $signature = (string) $request->header('x-paystack-signature');
        // Always Paystack's own gateway/secret, never "whichever provider
        // is active now" — Paystack can still deliver a webhook for an
        // order placed before the store switched its active provider.
        $gateway = PaymentGatewayFactory::forProvider('paystack');

        if (! $gateway->verifyWebhookSignature($request->getContent(), $signature)) {
            Log::warning('Paystack webhook rejected: bad signature.');

            return response('Invalid signature', 400);
        }

        $event = $request->input('event');
        $reference = $request->input('data.reference');

        if ($event !== 'charge.success' || ! $reference) {
            // Every other event type is acknowledged and ignored — this
            // integration only cares about successful-charge confirmation.
            return response('OK');
        }

        $payment = Payment::query()->where('reference', $reference)->first();

        if (! $payment) {
            Log::warning('Paystack webhook: unknown payment reference.', ['reference' => $reference]);

            return response('OK');
        }

        // Re-verify against the provider directly rather than trusting the
        // webhook body's own status field (M11 §29) — the signature check
        // above proves the request came from Paystack, not that the
        // payload wasn't for a different, earlier state of this reference.
        $result = $gateway->verify($reference);

        if ($result->status === PaymentStatus::Paid) {
            $orders->markPaid($payment->order, $payment);
        } elseif ($result->status === PaymentStatus::Failed) {
            $orders->markFailed($payment->order, $payment);
        }

        return response('OK');
    }
}
