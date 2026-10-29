<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\SiteSetting;
use Tests\Feature\Portal\PortalTestCase;

class SeoPageTest extends PortalTestCase
{
    public function test_a_super_admin_sees_the_seo_health_check(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/portal/admin/seo')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Seo/Index')
                ->where('aiTraining', true)
                ->has('summary.score')
                ->where('checks', fn ($checks) => collect($checks)->pluck('id')->contains('llms')
                    && collect($checks)->pluck('id')->contains('faqs')
                    && collect($checks)->every(fn ($c) => in_array($c['status'], ['pass', 'warn', 'fail'], true))));
    }

    public function test_an_admin_without_settings_permission_cannot_open_it(): void
    {
        $this->actingAs($this->admin())->get('/portal/admin/seo')->assertForbidden();
        $this->actingAs($this->admin())->put('/portal/admin/seo', ['ai_training' => false])->assertForbidden();
    }

    public function test_blocking_training_crawlers_updates_robots_txt_but_keeps_answer_engines(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/portal/admin/seo', ['ai_training' => false])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse(SiteSetting::current()->refresh()->seo_ai_training);

        $robots = $this->get('/robots.txt')->getContent();
        $this->assertStringContainsString("User-agent: GPTBot\nDisallow: /\n", $robots);
        $this->assertStringContainsString("User-agent: OAI-SearchBot\nAllow: /\n", $robots);
    }
}
