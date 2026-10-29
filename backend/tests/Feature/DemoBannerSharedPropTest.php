<?php

namespace Tests\Feature;

use Tests\Feature\Portal\PortalTestCase;

class DemoBannerSharedPropTest extends PortalTestCase
{
    protected function tearDown(): void
    {
        config(['demo.enabled' => false]);

        parent::tearDown();
    }

    public function test_demo_mode_is_shared_as_false_by_default(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/')->assertInertia(fn ($page) => $page->where('demoMode', false));
    }

    public function test_demo_mode_is_shared_as_true_when_enabled(): void
    {
        config(['demo.enabled' => true]);

        $this->get('/')->assertInertia(fn ($page) => $page->where('demoMode', true));
    }
}
