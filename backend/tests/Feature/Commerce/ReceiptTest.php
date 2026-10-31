<?php

namespace Tests\Feature\Commerce;

use App\Models\Client;
use App\Models\Order;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Portal\PortalTestCase;

class ReceiptTest extends PortalTestCase
{
    public function test_a_signed_link_grants_access_without_authentication(): void
    {
        $order = Order::factory()->create();

        $url = URL::signedRoute('receipt.show', ['order' => $order->order_number]);

        $this->get($url)->assertOk();
    }

    public function test_an_unsigned_guest_request_is_forbidden(): void
    {
        $order = Order::factory()->create();

        $this->get("/receipt/{$order->order_number}")->assertForbidden();
    }

    public function test_the_owning_client_can_view_their_receipt(): void
    {
        $client = Client::factory()->create();
        $order = Order::factory()->create(['client_id' => $client->id]);

        $this->actingAs($this->clientUser($client))
            ->get("/receipt/{$order->order_number}")
            ->assertOk();
    }

    public function test_another_clients_receipt_is_not_accessible(): void
    {
        $client = Client::factory()->create();
        $order = Order::factory()->create(['client_id' => $client->id]);

        $this->actingAs($this->clientUser())
            ->get("/receipt/{$order->order_number}")
            ->assertForbidden();
    }

    public function test_staff_with_manage_orders_can_view_any_receipt(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin())
            ->get("/receipt/{$order->order_number}")
            ->assertOk();
    }

    public function test_a_developer_without_manage_orders_cannot_view_an_arbitrary_receipt(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->developer())
            ->get("/receipt/{$order->order_number}")
            ->assertForbidden();
    }
}
