<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\Order;

class ClientOrdersTest extends PortalTestCase
{
    public function test_a_client_only_sees_their_own_orders(): void
    {
        $client = Client::factory()->create();
        $mine = Order::factory()->create(['client_id' => $client->id]);
        Order::factory()->create();

        $this->actingAs($this->clientUser($client))
            ->get('/portal/orders')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Client/Orders/Index')
                ->has('orders', 1)
                ->where('orders.0.order_number', $mine->order_number));
    }

    public function test_an_order_placed_by_the_users_own_account_is_visible(): void
    {
        $user = $this->clientUser();
        $order = Order::factory()->create(['user_id' => $user->id, 'client_id' => null]);

        $this->actingAs($user)
            ->get('/portal/orders')
            ->assertInertia(fn ($page) => $page->has('orders', 1));
    }

    public function test_a_client_with_no_orders_sees_an_empty_list(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/orders')
            ->assertInertia(fn ($page) => $page->has('orders', 0));
    }

    public function test_a_client_can_view_their_own_order_in_the_portal(): void
    {
        $client = Client::factory()->create();
        $order = Order::factory()->create(['client_id' => $client->id]);

        $this->actingAs($this->clientUser($client))
            ->get("/portal/orders/{$order->order_number}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Client/Orders/Show')
                ->where('order.order_number', $order->order_number));
    }

    public function test_a_client_cannot_view_another_clients_order_in_the_portal(): void
    {
        $client = Client::factory()->create();
        $order = Order::factory()->create(['client_id' => $client->id]);

        $this->actingAs($this->clientUser())
            ->get("/portal/orders/{$order->order_number}")
            ->assertForbidden();
    }

    public function test_staff_cannot_use_the_client_orders_route_even_with_manage_orders(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin())
            ->get("/portal/orders/{$order->order_number}")
            ->assertForbidden();
    }

    public function test_a_super_admin_cannot_see_a_my_orders_list(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/orders')
            ->assertForbidden();
    }

    public function test_staff_roles_cannot_see_a_my_orders_list(): void
    {
        $this->actingAs($this->projectManager())->get('/portal/orders')->assertForbidden();
        $this->actingAs($this->developer())->get('/portal/orders')->assertForbidden();
    }
}
