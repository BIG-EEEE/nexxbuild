<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCheckoutRequest;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Services\Commerce\CartService;
use App\Services\Commerce\OrderService;
use App\Services\Payments\DemoPaymentGateway;
use App\Services\Payments\PaymentGatewayFactory;
use App\Support\Demo\DemoMode;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly CartService $cart,
    ) {}

    public function show(): Response|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return to_route('cart.show')->with('error', 'Your cart is empty.');
        }

        $user = request()->user();

        return Inertia::render('Public/Checkout', [
            'items' => $this->cart->items(),
            'subtotal' => $this->cart->subtotal(),
            'currency' => $this->cart->currency(),
            'paymentsEnabled' => PaymentSetting::active() !== null || DemoMode::enabled(),
            'customer' => $user && ! $user->isClient() ? null : [
                'name' => $user?->name,
                'email' => $user?->email,
            ],
        ]);
    }

    public function store(StoreCheckoutRequest $request): RedirectResponse|SymfonyResponse
    {
        if ($this->cart->isEmpty()) {
            return to_route('cart.show')->with('error', 'Your cart is empty.');
        }

        $activeProvider = PaymentSetting::active();
        $provider = DemoMode::enabled() ? DemoPaymentGateway::PROVIDER : $activeProvider?->provider;

        if (! $provider) {
            return back()->with('error', 'Payments aren\'t available right now — please try again shortly.');
        }

        $order = $this->orders->createPendingOrder(
            lines: $this->cart->items(),
            customer: [
                'name' => $request->validated('customer_name'),
                'email' => $request->validated('customer_email'),
                'phone' => $request->validated('customer_phone'),
            ],
            user: $request->user(),
        );

        $gateway = PaymentGatewayFactory::make();
        $init = $gateway->initialize($order, route('checkout.callback'));

        if (! $init->successful) {
            return to_route('checkout.show')->with('error', $init->error ?? 'Payment initialization failed.');
        }

        Payment::create([
            'order_id' => $order->id,
            'provider' => $provider,
            'reference' => $init->reference,
            'amount' => $order->total,
            'currency' => $order->currency,
            'status' => 'pending',
        ]);

        $order->update([
            'payment_provider' => $provider,
            'payment_reference' => $init->reference,
        ]);

        $this->cart->clear();

        return Inertia::location($init->authorizationUrl);
    }
}
