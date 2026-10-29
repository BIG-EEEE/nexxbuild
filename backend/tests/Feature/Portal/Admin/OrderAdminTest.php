<?php

namespace Tests\Feature\Portal\Admin;

use App\Enums\OrderStatus;
use App\Models\Client;
use App\Models\Order;
use Tests\Feature\Portal\PortalTestCase;

class OrderAdminTest extends PortalTestCase
{
    public function test_guests_cannot_access_orders(): void
    {
        $this->get('/portal/admin/commerce/orders')->assertRedirect('/login');
    }

    public function test_a_super_admin_can_list_orders(): void
    {
        Order::factory()->count(3)->create();

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/commerce/orders')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Commerce/Orders/Index')
                ->has('orders', 3));
    }

    public function test_orders_can_be_filtered_by_status(): void
    {
        Order::factory()->create(['status' => OrderStatus::Completed]);
        Order::factory()->create(['status' => OrderStatus::Pending]);

        $this->actingAs($this->admin())
            ->get('/portal/admin/commerce/orders?status=completed')
            ->assertInertia(fn ($page) => $page->has('orders', 1));
    }

    public function test_orders_can_be_searched_by_order_number(): void
    {
        $order = Order::factory()->create();
        Order::factory()->create();

        $this->actingAs($this->admin())
            ->get("/portal/admin/commerce/orders?search={$order->order_number}")
            ->assertInertia(fn ($page) => $page
                ->has('orders', 1)
                ->where('orders.0.order_number', $order->order_number));
    }

    public function test_a_project_manager_cannot_view_orders(): void
    {
        $this->actingAs($this->projectManager())
            ->get('/portal/admin/commerce/orders')
            ->assertForbidden();
    }

    public function test_a_developer_cannot_view_orders(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/commerce/orders')
            ->assertForbidden();
    }

    public function test_a_client_cannot_view_the_admin_orders_list(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/commerce/orders')
            ->assertForbidden();
    }

    public function test_an_admin_can_view_a_single_order(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin())
            ->get("/portal/admin/commerce/orders/{$order->order_number}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Commerce/Orders/Show')
                ->where('order.order_number', $order->order_number));
    }

    public function test_an_admin_can_update_an_orders_status(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Processing]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/commerce/orders/{$order->order_number}", [
                'status' => OrderStatus::Completed->value,
                'notes' => 'Delivered digitally.',
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Completed, $order->fresh()->status);
    }

    public function test_a_client_cannot_view_another_clients_order_via_the_admin_route(): void
    {
        $client = Client::factory()->create();
        $order = Order::factory()->create(['client_id' => $client->id]);

        $this->actingAs($this->clientUser())
            ->get("/portal/admin/commerce/orders/{$order->order_number}")
            ->assertForbidden();
    }
}
