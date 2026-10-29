<?php

namespace App\Http\Controllers\Public;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Commerce\OrderService;
use App\Services\Payments\PaymentGatewayFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Where Paystack sends the customer's browser back to after a payment
 * attempt. This is a UX convenience only — it verifies the same way the
 * webhook does and is equally safe if the customer never comes back
 * here at all, since the webhook is the authoritative confirmation
 * (M11 §18/§19). Whichever of the two arrives first wins; the other is a
 * no-op via OrderService's idempotency check.
 */
class PaymentCallbackController extends Controller
{
    public function __invoke(Request $request, OrderService $orders): RedirectResponse
    {
        $reference = (string) $request->query('reference');
        $payment = Payment::query()->where('reference', $reference)->first();

        if (! $payment) {
            return to_route('shop.index')->with('error', 'We couldn\'t find that payment.');
        }

        $result = PaymentGatewayFactory::forProvider($payment->provider)->verify($reference);
        $order = $payment->order;

        if ($result->status === PaymentStatus::Paid) {
            $orders->markPaid($order, $payment);
        } elseif ($result->status === PaymentStatus::Failed) {
            $orders->markFailed($order, $payment);
        }

        return redirect(URL::signedRoute('receipt.show', ['order' => $order->order_number]));
    }
}
