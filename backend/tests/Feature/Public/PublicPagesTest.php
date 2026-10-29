<?php

namespace Tests\Feature\Public;

use App\Models\MarqueeImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Home'));
    }

    public function test_homepage_only_shows_active_marquee_images_in_order(): void
    {
        MarqueeImage::factory()->create(['path' => '/images/marquee/hidden.jpg', 'is_active' => false, 'order' => 0]);
        MarqueeImage::factory()->create(['path' => '/images/marquee/second.jpg', 'is_active' => true, 'order' => 1]);
        MarqueeImage::factory()->create(['path' => '/images/marquee/first.jpg', 'is_active' => true, 'order' => 0]);

        $this->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('marqueeImages', 2)
                ->where('marqueeImages.0.path', '/images/marquee/first.jpg')
                ->where('marqueeImages.1.path', '/images/marquee/second.jpg')
            );
    }

    public function test_about_page_renders(): void
    {
        $this->get('/about')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/About'));
    }

    public function test_services_page_renders(): void
    {
        $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Services'));
    }

    public function test_work_page_renders(): void
    {
        $this->get('/work')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Work'));
    }

    public function test_shop_page_renders(): void
    {
        $this->get('/shop')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Shop'));
    }

    public function test_contact_page_renders(): void
    {
        $this->get('/contact')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Contact'));
    }
}
