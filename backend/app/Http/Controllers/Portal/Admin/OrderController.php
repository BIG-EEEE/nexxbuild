<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()
            ->with('items:id,order_id,product_name,quantity')
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->string('payment_status')->toString(), fn ($query, $status) => $query->where('payment_status', $status))
            ->when($request->string('search')->toString(), fn ($query, $search) => $query->where(
                fn ($q) => $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
            ))
            ->latest()
            ->get();

        return Inertia::render('Portal/Admin/Commerce/Orders/Index', [
            'orders' => $orders,
            'filters' => $request->only(['status', 'payment_status', 'search']),
        ]);
    }

    public function show(Order $order): Response
    {
        $this->authorize('view', $order);

        return Inertia::render('Portal/Admin/Commerce/Orders/Show', [
            'order' => $order->load(['items.product:id,name,slug', 'payments', 'user:id,name,email', 'client:id,name']),
        ]);
    }

    public function update(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $order->update($request->validated());

        return back()->with('success', 'Order updated.');
    }

    /**
     * Same `viewAny` gate as the list this exports (M12 §3) — an export
     * endpoint is not a separate authorization surface.
     */
    public function export(): StreamedResponse
    {
        $this->authorize('viewAny', Order::class);

        $orders = Order::query()->orderByDesc('created_at')->get();

        return Csv::download(
            'orders-'.now()->format('Y-m-d').'.csv',
            ['Order number', 'Customer name', 'Customer email', 'Currency', 'Total', 'Status', 'Payment status', 'Placed at'],
            $orders->map(fn (Order $order) => [
                $order->order_number,
                $order->customer_name,
                $order->customer_email,
                $order->currency,
                $order->total,
                $order->status->value,
                $order->payment_status->value,
                $order->created_at->toDateTimeString(),
            ]),
        );
    }
}
