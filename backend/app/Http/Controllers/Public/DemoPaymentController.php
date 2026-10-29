<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\Demo\DemoMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The demo stand-in for a real Paystack/Stripe hosted checkout page (M17.2
 * — see DemoPaymentGateway). Only ever reachable while DemoMode::enabled()
 * is true; a real customer install has no route pointing here at all.
 */
class DemoPaymentController extends Controller
{
    public function show(Request $request, string $reference): Response|SymfonyResponse
    {
        abort_unless(DemoMode::enabled(), 404);

        $payment = Payment::query()->where('reference', $reference)->firstOrFail();

        return Inertia::render('Public/DemoPayment', [
            'reference' => $reference,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'confirmUrl' => route('checkout.callback', ['reference' => $reference]),
            'cancelUrl' => route('checkout.demo-pay.cancel', ['reference' => $reference]),
        ]);
    }

    public function cancel(string $reference): RedirectResponse
    {
        abort_unless(DemoMode::enabled(), 404);

        return to_route('checkout.show')->with('error', 'Demo payment cancelled.');
    }
}
