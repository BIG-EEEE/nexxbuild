<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\PricingSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PricingSettingAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    public function test_an_admin_with_only_manage_website_cannot_update_pricing_settings(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)
            ->put('/portal/admin/pricing/settings', ['default_currency' => 'GHS', 'enabled_currencies' => ['GHS']])
            ->assertForbidden();
    }

    public function test_a_super_admin_can_update_pricing_settings(): void
    {
        $current = PricingSetting::current();

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/pricing/settings', [
                'hero_heading' => 'New heading',
                'default_currency' => 'USD',
                'enabled_currencies' => ['USD', 'GHS'],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pricing_settings', [
            'id' => $current->id,
            'hero_heading' => 'New heading',
            'default_currency' => 'USD',
        ]);
    }

    public function test_enabled_currencies_must_be_valid_codes(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/pricing/settings', [
                'default_currency' => 'GHS',
                'enabled_currencies' => ['NOTREAL'],
            ])
            ->assertSessionHasErrors('enabled_currencies.0');
    }

    public function test_selected_faqs_must_be_real_global_faqs(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/pricing/settings', [
                'default_currency' => 'GHS',
                'enabled_currencies' => ['GHS'],
                'faq_ids' => [99999],
            ])
            ->assertSessionHasErrors('faq_ids.0');
    }

    public function test_a_real_faq_selection_persists(): void
    {
        $faq = Faq::factory()->create();

        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/pricing/settings', [
                'default_currency' => 'GHS',
                'enabled_currencies' => ['GHS'],
                'faq_ids' => [$faq->id],
            ])
            ->assertRedirect();

        $this->assertSame([$faq->id], PricingSetting::current()->fresh()->faq_ids);
    }

    public function test_pricing_settings_seo_can_be_overridden(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/pricing/settings', [
                'default_currency' => 'GHS',
                'enabled_currencies' => ['GHS'],
                'seo' => ['title' => 'Custom SEO Title'],
            ])
            ->assertRedirect();

        $this->assertSame('Custom SEO Title', PricingSetting::current()->fresh()->seo->title);
    }
}
