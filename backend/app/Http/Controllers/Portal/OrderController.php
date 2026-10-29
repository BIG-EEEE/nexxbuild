<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "My orders" for the client portal (M11 §22) — a client-native detail
 * view that stays inside PortalLayout, unlike the public /receipt route
 * (which a client could still reach directly, e.g. from the confirmation
 * email, but which drops portal chrome since it's meant for guests too).
 *
 * Client-only, deliberately: this is "what I bought", a customer concept,
 * not a staff one — staff manage every order through the separate admin
 * Orders workspace (Portal\Admin\OrderController) instead. No `role:`
 * route middleware here (this app's convention, see routes/portal.php)
 * — guarded with `isClient()` in the controller, same as
 * ClientProjectController.
 */
class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isClient(), 403);

        $orders = Order::query()
            ->where(fn ($query) => $query
                ->where('user_id', $user->id)
                ->when($user->client_id, fn ($q) => $q->orWhere('client_id', $user->client_id)))
            ->with('items:id,order_id,product_name,quantity')
            ->latest()
            ->get();

        return Inertia::render('Portal/Client/Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $user = $request->user();
        abort_unless($user->isClient() && $order->ownedBy($user), 403);

        return Inertia::render('Portal/Client/Orders/Show', [
            'order' => $order->load(['items.product:id,name,slug', 'payments']),
        ]);
    }
}
