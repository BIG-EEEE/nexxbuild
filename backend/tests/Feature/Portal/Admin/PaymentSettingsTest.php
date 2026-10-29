<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\PaymentSetting;
use Tests\Feature\Portal\PortalTestCase;

class PaymentSettingsTest extends PortalTestCase
{
    public function test_guests_cannot_access_payment_settings(): void
    {
        $this->get('/portal/admin/commerce/payment-settings')->assertRedirect('/login');
    }

    public function test_only_a_super_admin_can_view_payment_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/commerce/payment-settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Commerce/PaymentSettings')
                ->has('providers', 2)
                ->where('providers.0.hasSecretKey', false));
    }

    public function test_an_admin_cannot_view_payment_settings(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/commerce/payment-settings')
            ->assertForbidden();
    }

    public function test_the_secret_key_is_never_sent_to_the_frontend(): void
    {
        PaymentSetting::forProvider('paystack')->update(['secret_key' => 'sk_live_super_secret']);

        $response = $this->actingAs($this->superAdmin())->get('/portal/admin/commerce/payment-settings');

        $response->assertOk();
        $response->assertDontSee('sk_live_super_secret');
        $response->assertInertia(fn ($page) => $page->where('providers.0.hasSecretKey', true));
    }

    public function test_a_super_admin_can_update_payment_settings(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/commerce/payment-settings', [
                'provider' => 'paystack',
                'enabled' => true,
                'test_mode' => false,
                'public_key' => 'pk_live_abc',
                'secret_key' => 'sk_live_abc',
                'currency' => 'GHS',
            ])
            ->assertRedirect();

        $settings = PaymentSetting::forProvider('paystack');
        $this->assertTrue($settings->enabled);
        $this->assertSame('sk_live_abc', $settings->secret_key);
    }

    public function test_leaving_the_secret_key_blank_keeps_the_existing_value(): void
    {
        PaymentSetting::forProvider('paystack')->update(['secret_key' => 'sk_existing']);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/commerce/payment-settings', [
                'provider' => 'paystack',
                'enabled' => true,
                'test_mode' => true,
                'public_key' => 'pk_test_abc',
                'secret_key' => '',
                'currency' => 'GHS',
            ])
            ->assertRedirect();

        $this->assertSame('sk_existing', PaymentSetting::forProvider('paystack')->secret_key);
    }

    public function test_enabling_one_provider_disables_the_other(): void
    {
        PaymentSetting::forProvider('paystack')->update(['enabled' => true]);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/commerce/payment-settings', [
                'provider' => 'stripe',
                'enabled' => true,
                'test_mode' => true,
                'public_key' => 'pk_test_stripe',
                'secret_key' => 'sk_test_stripe',
                'webhook_secret' => 'whsec_test',
                'currency' => 'USD',
            ])
            ->assertRedirect();

        $this->assertFalse(PaymentSetting::forProvider('paystack')->fresh()->enabled);
        $this->assertTrue(PaymentSetting::forProvider('stripe')->fresh()->enabled);
    }

    public function test_leaving_the_stripe_webhook_secret_blank_keeps_the_existing_value(): void
    {
        PaymentSetting::forProvider('stripe')->update(['webhook_secret' => 'whsec_existing']);

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/commerce/payment-settings', [
                'provider' => 'stripe',
                'enabled' => false,
                'test_mode' => true,
                'public_key' => 'pk_test_stripe',
                'secret_key' => '',
                'webhook_secret' => '',
                'currency' => 'USD',
            ])
            ->assertRedirect();

        $this->assertSame('whsec_existing', PaymentSetting::forProvider('stripe')->webhook_secret);
    }
}
