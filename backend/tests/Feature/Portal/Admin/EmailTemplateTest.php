<?php

namespace Tests\Feature\Portal\Admin;

use App\Mail\OrderConfirmationMail;
use App\Models\EmailTemplate;
use App\Models\Order;
use App\Models\OrderItem;
use Tests\Feature\Portal\PortalTestCase;

class EmailTemplateTest extends PortalTestCase
{
    public function test_guests_cannot_access_email_templates(): void
    {
        $this->get('/portal/admin/communications/email/templates')->assertRedirect('/login');
    }

    public function test_an_admin_cannot_access_email_templates(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/admin/communications/email/templates')
            ->assertForbidden();
    }

    public function test_a_super_admin_sees_the_order_confirmation_template_uncustomized_by_default(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/communications/email/templates')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Communications/EmailTemplates/Index')
                ->where('templates.0.key', 'order_confirmation')
                ->where('templates.0.customized', false));
    }

    public function test_a_super_admin_can_customize_a_template_with_valid_tokens(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/email/templates/order_confirmation', [
                'subject' => 'Thanks {{customer_name}}, order {{order_number}} confirmed',
                'intro' => 'Hi {{customer_name}}, your total was {{order_total}}.',
                'button_label' => 'See receipt',
                'footer' => 'From {{site_name}}',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('email_templates', [
            'key' => 'order_confirmation',
            'button_label' => 'See receipt',
            'is_active' => true,
        ]);
    }

    public function test_an_unknown_token_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/email/templates/order_confirmation', [
                'subject' => 'Hi {{made_up_token}}',
                'intro' => 'Body',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('subject');

        $this->assertDatabaseMissing('email_templates', ['key' => 'order_confirmation']);
    }

    public function test_updating_an_unknown_template_key_returns_404(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/communications/email/templates/not_a_real_template', [
                'subject' => 'Hi',
                'intro' => 'Body',
            ])
            ->assertNotFound();
    }

    public function test_customized_active_template_is_used_for_the_real_order_confirmation_email(): void
    {
        EmailTemplate::create([
            'key' => 'order_confirmation',
            'subject' => 'Custom subject for {{order_number}}',
            'intro' => 'Custom intro for {{customer_name}}.',
            'button_label' => 'Custom button',
            'footer' => 'Custom footer from {{site_name}}',
            'is_active' => true,
        ]);

        $order = Order::factory()->create(['order_number' => 'KMD-TEST-001', 'customer_name' => 'Ama Boateng']);
        OrderItem::factory()->create(['order_id' => $order->id]);

        $mail = new OrderConfirmationMail($order->load('items'));
        $rendered = $mail->render();

        $this->assertStringContainsString('Custom intro for Ama Boateng', $rendered);
        $this->assertStringContainsString('Custom button', $rendered);
        $this->assertStringContainsString('Custom footer', $rendered);
    }

    public function test_inactive_template_falls_back_to_default_copy(): void
    {
        EmailTemplate::create([
            'key' => 'order_confirmation',
            'subject' => 'Custom subject',
            'intro' => 'Custom intro that should not appear.',
            'is_active' => false,
        ]);

        $order = Order::factory()->create(['customer_name' => 'Kojo Mensah']);
        OrderItem::factory()->create(['order_id' => $order->id]);

        $mail = new OrderConfirmationMail($order->load('items'));
        $rendered = $mail->render();

        $this->assertStringContainsString('Thanks for your order, Kojo Mensah', $rendered);
        $this->assertStringNotContainsString('Custom intro that should not appear', $rendered);
    }
}
