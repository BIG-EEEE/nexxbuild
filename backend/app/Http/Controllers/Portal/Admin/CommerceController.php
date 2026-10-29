<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Commerce hub (M11 §4/§24) — mirrors the M10 Website Manager
 * pattern: an entry point over Products/Orders/Payment settings, not a
 * fourth top-level nav item for each.
 */
class CommerceController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('manage-products') || $request->user()->can('manage-orders'), 403);

        return Inertia::render('Portal/Admin/Commerce/Index', [
            'canManageProducts' => $request->user()->can('manage-products'),
            'canManageOrders' => $request->user()->can('manage-orders'),
            'canManageSettings' => $request->user()->can('manage-settings'),
            'pendingOrdersCount' => $request->user()->can('manage-orders')
                ? Order::query()->where('status', 'pending')->count()
                : 0,
        ]);
    }
}
