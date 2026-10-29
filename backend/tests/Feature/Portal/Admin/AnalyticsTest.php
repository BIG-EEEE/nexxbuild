<?php

namespace Tests\Feature\Portal\Admin;

use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Tests\Feature\Portal\PortalTestCase;

class AnalyticsTest extends PortalTestCase
{
    public function test_guests_cannot_access_analytics(): void
    {
        $this->get('/portal/admin/analytics')->assertRedirect('/login');
    }

    public function test_a_super_admin_can_view_analytics(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Admin/Analytics/Index'));
    }

    public function test_an_admin_can_view_analytics(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/analytics')
            ->assertOk();
    }

    public function test_a_project_manager_cannot_view_analytics(): void
    {
        $this->actingAs($this->projectManager())
            ->get('/portal/admin/analytics')
            ->assertForbidden();
    }

    public function test_a_developer_cannot_view_analytics(): void
    {
        $this->actingAs($this->developer())
            ->get('/portal/admin/analytics')
            ->assertForbidden();
    }

    public function test_a_client_cannot_view_analytics(): void
    {
        $this->actingAs($this->clientUser())
            ->get('/portal/admin/analytics')
            ->assertForbidden();
    }

    public function test_analytics_is_honestly_empty_with_no_data(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics')
            ->assertInertia(fn ($page) => $page
                ->where('analytics.revenue', [])
                ->where('analytics.orders.total', 0)
                ->where('analytics.clients.total', 0)
                ->where('analytics.inquiries.total', 0));
    }

    public function test_revenue_is_correctly_summed_per_currency_and_excludes_out_of_range_orders(): void
    {
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '100.00', 'created_at' => now()]);
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '50.00', 'created_at' => now()]);
        Order::factory()->paid()->create(['currency' => 'USD', 'total' => '30.00', 'created_at' => now()]);
        // Outside the selected range — must not be counted.
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '9999.00', 'created_at' => now()->subYears(2)]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics?range=30d')
            ->assertInertia(fn ($page) => $page->where('analytics.revenue', function ($revenue) {
                $ghs = collect($revenue)->firstWhere('currency', 'GHS');
                $usd = collect($revenue)->firstWhere('currency', 'USD');
                $this->assertEquals(150.0, $ghs['paid']);
                $this->assertEquals(30.0, $usd['paid']);

                return true;
            }));
    }

    public function test_pending_and_failed_totals_are_tracked_separately_from_paid(): void
    {
        Order::factory()->create(['currency' => 'GHS', 'total' => '40.00', 'payment_status' => PaymentStatus::Pending, 'created_at' => now()]);
        Order::factory()->create(['currency' => 'GHS', 'total' => '25.00', 'payment_status' => PaymentStatus::Failed, 'created_at' => now()]);
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '10.00', 'created_at' => now()]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics?range=30d')
            ->assertInertia(fn ($page) => $page->where('analytics.revenue', function ($revenue) {
                $ghs = collect($revenue)->firstWhere('currency', 'GHS');
                $this->assertEquals(10.0, $ghs['paid']);
                $this->assertEquals(40.0, $ghs['pending']);
                $this->assertEquals(25.0, $ghs['failed']);

                return true;
            }));
    }

    public function test_best_selling_products_only_counts_paid_orders(): void
    {
        $product = Product::factory()->create(['name' => 'Popular Product']);

        $paidOrder = Order::factory()->paid()->create(['created_at' => now()]);
        OrderItem::factory()->create(['order_id' => $paidOrder->id, 'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 3, 'subtotal' => '90.00']);

        $unpaidOrder = Order::factory()->create(['payment_status' => PaymentStatus::Pending, 'created_at' => now()]);
        OrderItem::factory()->create(['order_id' => $unpaidOrder->id, 'product_id' => $product->id, 'product_name' => $product->name, 'quantity' => 50, 'subtotal' => '1000.00']);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics?range=30d')
            ->assertInertia(fn ($page) => $page->where('analytics.products.best_selling', function ($bestSelling) {
                $this->assertSame(3, $bestSelling[0]['units_sold']);

                return true;
            }));
    }

    public function test_products_with_no_paid_sales_are_listed_as_zero_sales(): void
    {
        $neverSold = Product::factory()->create(['name' => 'Never Sold', 'is_active' => true]);
        $sold = Product::factory()->create(['name' => 'Has Sales', 'is_active' => true]);

        $order = Order::factory()->paid()->create();
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $sold->id]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics')
            ->assertInertia(fn ($page) => $page->where('analytics.products.zero_sales', function ($zeroSales) use ($neverSold, $sold) {
                $ids = collect($zeroSales)->pluck('id');
                $this->assertTrue($ids->contains($neverSold->id));
                $this->assertFalse($ids->contains($sold->id));

                return true;
            }));
    }

    public function test_inquiry_conversion_rate_uses_the_real_converted_client_id_field(): void
    {
        ContactSubmission::factory()->count(3)->create(['created_at' => now()]);
        ContactSubmission::factory()->converted()->create(['created_at' => now()]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics?range=30d')
            ->assertInertia(fn ($page) => $page
                ->where('analytics.inquiries.total', 4)
                ->where('analytics.inquiries.converted_to_client', 1)
                ->where('analytics.inquiries.converted_to_client_pct', 25));
    }

    public function test_clients_with_orders_only_counts_distinct_clients_in_range(): void
    {
        $client = Client::factory()->create();
        Order::factory()->create(['client_id' => $client->id, 'created_at' => now()]);
        Order::factory()->create(['client_id' => $client->id, 'created_at' => now()]);
        Order::factory()->create(['client_id' => null, 'created_at' => now()]);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics?range=30d')
            ->assertInertia(fn ($page) => $page->where('analytics.clients.with_orders', 1));
    }

    public function test_custom_date_range_is_respected(): void
    {
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '20.00', 'created_at' => '2026-01-15']);
        Order::factory()->paid()->create(['currency' => 'GHS', 'total' => '999.00', 'created_at' => '2025-01-15']);

        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/analytics?range=custom&from=2026-01-01&to=2026-01-31')
            ->assertInertia(fn ($page) => $page->where('analytics.revenue', function ($revenue) {
                $ghs = collect($revenue)->firstWhere('currency', 'GHS');
                $this->assertEquals(20.0, $ghs['paid']);

                return true;
            }));
    }
}
