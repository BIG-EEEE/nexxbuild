<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-orders');
    }

    /**
     * Staff with `manage-orders`, or the customer/client the order
     * actually belongs to (M11 §22) — never a match on email alone,
     * which a guest could spoof; `Order::ownedBy` compares real
     * user_id/client_id foreign keys.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->can('manage-orders') || $order->ownedBy($user);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->can('manage-orders');
    }
}
