<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reachable three ways (M11 §15/§22/§29), and no other: a signed URL
 * (the redirect target right after checkout — tamper-proof and
 * unguessable without the signature, so a guest never needs an account
 * to see their own receipt), the owning client/user viewing it again
 * later, or staff with `manage-orders`. A bare `/receipt/{order_number}`
 * guess with none of those never resolves.
 */
class ReceiptController extends Controller
{
    public function show(Request $request, Order $order): Response
    {
        $user = $request->user();
        $authorized = $request->hasValidSignature()
            || ($user && $order->ownedBy($user))
            || ($user && $user->can('manage-orders'));

        abort_unless($authorized, 403);

        return Inertia::render('Public/Receipt', [
            'order' => $order->load(['items.product:id,name,slug', 'payments']),
        ]);
    }
}
