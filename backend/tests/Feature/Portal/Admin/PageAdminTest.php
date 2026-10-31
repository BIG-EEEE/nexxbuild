<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Page;
use Tests\Feature\Portal\PortalTestCase;

/**
 * M17 — page authoring is gated on `manage-website` exactly like blog
 * posts, not a separate content-role system. Mirrors PostAdminTest's
 * coverage since Page reuses the exact same block/sanitizer/SEO machinery.
 */
class PageAdminTest extends PortalTestCase
{
    /**
     * @return array<int, array<string, mixed>>
     */
    private function blocks(string $text = 'A real, useful paragraph about the topic.'): array
    {
        return [
            ['type' => 'paragraph', 'data' => ['html' => "<p>{$text}</p>"]],
        ];
    }

    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get('/portal/admin/pages')->assertRedirect('/login');
    }

    public function test_a_developer_cannot_view_pages(): void
    {
        $this->actingAs($this->developer())->get('/portal/admin/pages')->assertForbidden();
    }

    public function test_a_client_cannot_view_pages(): void
    {
        $this->actingAs($this->clientUser())->get('/portal/admin/pages')->assertForbidden();
    }

    public function test_an_admin_can_view_pages(): void
    {
        $this->actingAs($this->admin())->get('/portal/admin/pages')->assertOk();
    }

    public function test_a_super_admin_can_create_a_draft_page_with_empty_content(): void
    {
        $author = $this->admin();

        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'Privacy Policy',
            'slug' => 'privacy-policy',
            'content' => [],
            'template' => 'legal',
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $response->assertRedirect('/portal/admin/pages');
        $this->assertDatabaseHas('pages', ['slug' => 'privacy-policy', 'status' => 'draft']);
    }

    public function test_publishing_a_page_without_a_date_publishes_immediately(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'About Us',
            'slug' => 'about-us-page',
            'content' => $this->blocks(),
            'template' => 'standard',
            'author_id' => $author->id,
            'status' => 'published',
        ]);

        $page = Page::where('slug', 'about-us-page')->firstOrFail();
        $this->assertTrue($page->isLive());
    }

    public function test_a_future_published_at_makes_a_page_scheduled_not_live(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'Scheduled Page',
            'slug' => 'scheduled-page',
            'content' => $this->blocks(),
            'template' => 'standard',
            'author_id' => $author->id,
            'status' => 'published',
            'published_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ]);

        $page = Page::where('slug', 'scheduled-page')->firstOrFail();
        $this->assertTrue($page->isScheduled());
        $this->assertFalse($page->isLive());
    }

    public function test_duplicate_slugs_are_rejected(): void
    {
        Page::factory()->create(['slug' => 'existing-page-slug']);
        $author = $this->admin();

        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'Another Page',
            'slug' => 'existing-page-slug',
            'content' => $this->blocks(),
            'template' => 'blank',
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    /**
     * The exact reserved-slug protection M17 was built to guarantee —
     * an admin must never be able to create a page that could shadow (or
     * that will silently never be reachable because it's shadowed by) a
     * real system route.
     */
    public function test_a_reserved_slug_is_rejected(): void
    {
        $author = $this->admin();

        foreach (['blog', 'portal', 'login', 'about', 'shop'] as $reserved) {
            $response = $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
                'title' => 'Reserved Slug Attempt',
                'slug' => $reserved,
                'content' => $this->blocks(),
                'template' => 'blank',
                'author_id' => $author->id,
                'status' => 'draft',
            ]);

            $response->assertSessionHasErrors('slug');
            $this->assertDatabaseMissing('pages', ['slug' => $reserved]);
        }
    }

    public function test_seo_fields_are_persisted(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'SEO Test Page',
            'slug' => 'seo-test-page',
            'content' => $this->blocks(),
            'template' => 'blank',
            'author_id' => $author->id,
            'status' => 'draft',
            'seo' => ['title' => 'A Custom SEO Title', 'description' => 'A custom meta description.'],
        ]);

        $page = Page::where('slug', 'seo-test-page')->firstOrFail();
        $this->assertSame('A Custom SEO Title', $page->seo->title);
    }

    public function test_a_malformed_block_is_dropped_not_fatal(): void
    {
        $author = $this->admin();

        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'Malformed Block Test Page',
            'slug' => 'malformed-block-test-page',
            'content' => [
                ['type' => 'not-a-real-block', 'data' => ['whatever' => 'value']],
                ['type' => 'paragraph', 'data' => ['html' => '<p>Real content survives.</p>']],
            ],
            'template' => 'blank',
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $response->assertRedirect('/portal/admin/pages');
        $page = Page::where('slug', 'malformed-block-test-page')->firstOrFail();
        $this->assertCount(1, $page->content);
        $this->assertSame('paragraph', $page->content[0]['type']);
    }

    public function test_a_script_tag_in_a_paragraph_is_stripped(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/pages', [
            'title' => 'XSS Test Page',
            'slug' => 'xss-test-page',
            'content' => [
                ['type' => 'paragraph', 'data' => ['html' => '<p>Safe text<script>alert(1)</script></p>']],
            ],
            'template' => 'blank',
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $page = Page::where('slug', 'xss-test-page')->firstOrFail();
        $this->assertStringNotContainsString('<script>', $page->content[0]['data']['html']);
    }

    public function test_an_admin_can_delete_a_page(): void
    {
        $page = Page::factory()->create();

        $this->actingAs($this->admin())->delete("/portal/admin/pages/{$page->slug}")->assertRedirect();

        $this->assertDatabaseMissing('pages', ['id' => $page->id]);
    }

    public function test_a_developer_cannot_delete_a_page(): void
    {
        $page = Page::factory()->create();

        $this->actingAs($this->developer())->delete("/portal/admin/pages/{$page->slug}")->assertForbidden();

        $this->assertDatabaseHas('pages', ['id' => $page->id]);
    }

    public function test_an_admin_can_preview_a_draft_page(): void
    {
        $page = Page::factory()->create(['status' => 'draft']);

        $this->actingAs($this->admin())
            ->get("/portal/admin/pages/{$page->slug}/preview")
            ->assertOk()
            ->assertInertia(fn ($assert) => $assert->component('Public/Page')->where('isPreview', true));
    }
}
