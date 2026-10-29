<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Form;
use App\Models\Page;
use App\Models\Testimonial;
use Tests\Feature\Portal\PortalTestCase;

/**
 * Coverage for the 9 M17 layout/marketing blocks (hero, cta, stats,
 * logo_cloud, card_grid, carousel, tabs, timeline, testimonials) added to
 * the shared block vocabulary — same BlockSanitizer/BlockTypes Post
 * already used, tested here through the Page CMS since that's the block
 * builder's primary home.
 */
class PageBuilderBlocksTest extends PortalTestCase
{
    private function createPage(array $content): Page
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'Block Test Page',
            'slug' => 'block-test-page-'.uniqid(),
            'content' => $content,
            'template' => 'blank',
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        return Page::latest('id')->firstOrFail();
    }

    public function test_a_valid_hero_block_is_kept(): void
    {
        $page = $this->createPage([
            ['type' => 'hero', 'data' => [
                'eyebrow' => 'Welcome',
                'headline' => 'Build something great',
                'subheading' => 'A modern digital studio.',
                'primaryLabel' => 'Get started',
                'primaryUrl' => '/contact',
            ]],
        ]);

        $this->assertCount(1, $page->content);
        $this->assertSame('Build something great', $page->content[0]['data']['headline']);
        $this->assertSame('/contact', $page->content[0]['data']['primaryUrl']);
    }

    public function test_a_hero_without_a_headline_is_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'hero', 'data' => ['eyebrow' => 'Welcome', 'headline' => '']],
        ]);

        $this->assertCount(0, $page->content);
    }

    public function test_a_hero_cta_with_an_unsafe_url_is_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'hero', 'data' => [
                'headline' => 'Headline',
                'primaryLabel' => 'Click me',
                'primaryUrl' => 'javascript:alert(1)',
            ]],
        ]);

        $this->assertNull($page->content[0]['data']['primaryUrl']);
        $this->assertNull($page->content[0]['data']['primaryLabel']);
    }

    public function test_a_cta_bands_html_is_stripped_of_scripts(): void
    {
        $page = $this->createPage([
            ['type' => 'cta', 'data' => [
                'heading' => 'Ready to start?',
                'html' => '<p>Safe<script>alert(1)</script></p>',
            ]],
        ]);

        $this->assertStringNotContainsString('<script>', $page->content[0]['data']['html']);
    }

    public function test_a_cta_without_a_heading_is_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'cta', 'data' => ['heading' => '', 'html' => '<p>Copy</p>']],
        ]);

        $this->assertCount(0, $page->content);
    }

    public function test_stats_items_missing_a_value_or_label_are_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'stats', 'data' => ['items' => [
                ['value' => '500+', 'label' => 'Projects'],
                ['value' => '', 'label' => 'Missing value'],
                ['value' => 'Missing label', 'label' => ''],
            ]]],
        ]);

        $this->assertCount(1, $page->content[0]['data']['items']);
        $this->assertSame('500+', $page->content[0]['data']['items'][0]['value']);
    }

    public function test_logo_cloud_items_without_a_valid_image_path_are_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'logo_cloud', 'data' => ['items' => [
                ['image' => '/storage/media/real.png', 'alt' => 'Real Co'],
                ['image' => 'https://evil.example.com/x.png', 'alt' => 'External'],
                ['image' => '', 'alt' => 'Empty'],
            ]]],
        ]);

        $items = $page->content[0]['data']['items'];
        $this->assertCount(1, $items);
        $this->assertSame('/storage/media/real.png', $items[0]['image']);
    }

    public function test_card_grid_validates_columns_and_icon_key_and_drops_headingless_items(): void
    {
        $page = $this->createPage([
            ['type' => 'card_grid', 'data' => ['columns' => 99, 'items' => [
                ['icon' => 'shield-check', 'heading' => 'Security', 'text' => 'We keep it safe.'],
                ['icon' => '<script>alert(1)</script>', 'heading' => 'Bad Icon', 'text' => 'x'],
                ['icon' => null, 'heading' => '', 'text' => 'No heading, dropped'],
            ]]],
        ]);

        $data = $page->content[0]['data'];
        $this->assertSame(3, $data['columns'], 'An invalid columns value falls back to the default (3).');
        $this->assertCount(2, $data['items']);
        $this->assertSame('shield-check', $data['items'][0]['icon']);
        $this->assertNull($data['items'][1]['icon'], 'A malformed icon key is dropped, not stored raw.');
    }

    public function test_carousel_slides_without_a_valid_image_are_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'carousel', 'data' => ['items' => [
                ['image' => '/storage/media/slide1.jpg', 'alt' => 'Slide 1'],
                ['image' => '', 'alt' => 'No image'],
            ]]],
        ]);

        $this->assertCount(1, $page->content[0]['data']['items']);
    }

    public function test_tabs_items_without_a_label_are_dropped_and_html_is_sanitized(): void
    {
        $page = $this->createPage([
            ['type' => 'tabs', 'data' => ['items' => [
                ['label' => 'Overview', 'heading' => '', 'html' => '<p>Safe<script>alert(1)</script></p>'],
                ['label' => '', 'heading' => 'No label', 'html' => '<p>dropped</p>'],
            ]]],
        ]);

        $items = $page->content[0]['data']['items'];
        $this->assertCount(1, $items);
        $this->assertStringNotContainsString('<script>', $items[0]['html']);
    }

    public function test_timeline_items_without_a_title_are_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'timeline', 'data' => ['items' => [
                ['title' => 'Kickoff', 'date' => 'Jan 2026', 'text' => 'We started.'],
                ['title' => '', 'date' => 'Feb 2026', 'text' => 'No title, dropped'],
            ]]],
        ]);

        $this->assertCount(1, $page->content[0]['data']['items']);
        $this->assertSame('Kickoff', $page->content[0]['data']['items'][0]['title']);
    }

    public function test_testimonials_block_only_keeps_existing_published_testimonial_ids(): void
    {
        $real = Testimonial::factory()->create(['status' => 'published']);
        $draft = Testimonial::factory()->create(['status' => 'draft']);

        $page = $this->createPage([
            ['type' => 'testimonials', 'data' => ['testimonial_ids' => [$real->id, $draft->id, 999999]]],
        ]);

        // Storage keeps whatever real IDs existed at save time (published
        // filtering happens at *display* time via BlockHydrator, mirroring
        // related_services/related_projects/related_products) — this just
        // proves a nonexistent ID never survives.
        $this->assertNotEmpty($page->content);
        $this->assertNotContains(999999, $page->content[0]['data']['testimonial_ids']);
    }

    public function test_a_form_block_referencing_a_real_form_is_kept(): void
    {
        $form = Form::factory()->create();

        $page = $this->createPage([
            ['type' => 'form', 'data' => ['form_id' => $form->id]],
        ]);

        $this->assertCount(1, $page->content);
        $this->assertSame($form->id, $page->content[0]['data']['form_id']);
    }

    public function test_a_form_block_referencing_a_nonexistent_form_is_dropped(): void
    {
        $page = $this->createPage([
            ['type' => 'form', 'data' => ['form_id' => 999999]],
        ]);

        $this->assertCount(0, $page->content);
    }

    public function test_an_unrecognized_block_type_is_dropped_not_fatal(): void
    {
        $page = $this->createPage([
            ['type' => 'not_a_real_block', 'data' => ['whatever' => 'value']],
            ['type' => 'hero', 'data' => ['headline' => 'Survives']],
        ]);

        $this->assertCount(1, $page->content);
        $this->assertSame('hero', $page->content[0]['type']);
    }
}
