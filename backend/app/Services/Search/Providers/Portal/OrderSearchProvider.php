<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Order;
use App\Models\User;

class OrderSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Orders';
    }

    public function authorize(User $user): bool
    {
        return $user->isClient() || $user->can('manage-orders');
    }

    public function search(User $user, string $term): array
    {
        if ($user->isClient()) {
            return Order::query()
                ->where('client_id', $user->client_id)
                ->where('order_number', 'like', "%{$term}%")
                ->limit(self::LIMIT)
                ->get(['id', 'order_number', 'currency', 'total'])
                ->map(fn (Order $o) => [
                    'title' => $o->order_number,
                    'subtitle' => "{$o->currency} {$o->total}",
                    'url' => "/portal/orders/{$o->order_number}",
                ])
                ->all();
        }

        return Order::query()
            ->where(fn ($q) => $q->where('order_number', 'like', "%{$term}%")
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhere('customer_email', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'order_number', 'customer_name', 'currency', 'total'])
            ->map(fn (Order $o) => [
                'title' => $o->order_number,
                'subtitle' => "{$o->customer_name} · {$o->currency} {$o->total}",
                'url' => "/portal/admin/commerce/orders/{$o->order_number}",
            ])
            ->all();
    }
}
