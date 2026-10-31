<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use Tests\Feature\Portal\PortalTestCase;

/**
 * M13 §26/§38 — blog authoring is gated on `manage-website` exactly like
 * Services/Portfolio, not a separate content-role system. Developers and
 * Clients hold neither permission, so they get nothing here.
 *
 * M13.1 — `content` is a block array (see App\Support\Blog\BlockTypes),
 * not Markdown text; `blocks()` below builds a minimal valid payload.
 */
class PostAdminTest extends PortalTestCase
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
        $this->get('/portal/admin/blog/posts')->assertRedirect('/login');
    }

    public function test_a_developer_cannot_view_posts(): void
    {
        $this->actingAs($this->developer())->get('/portal/admin/blog/posts')->assertForbidden();
    }

    public function test_a_project_manager_cannot_view_posts(): void
    {
        $this->actingAs($this->projectManager())->get('/portal/admin/blog/posts')->assertForbidden();
    }

    public function test_a_client_cannot_view_posts(): void
    {
        $this->actingAs($this->clientUser())->get('/portal/admin/blog/posts')->assertForbidden();
    }

    public function test_an_admin_can_view_posts(): void
    {
        $this->actingAs($this->admin())->get('/portal/admin/blog/posts')->assertOk();
    }

    public function test_a_super_admin_can_create_a_draft_post(): void
    {
        $author = $this->admin();

        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'Choosing a Website Developer in Ghana',
            'slug' => 'choosing-a-website-developer-in-ghana',
            'content' => $this->blocks(),
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $response->assertRedirect('/portal/admin/blog/posts');
        $this->assertDatabaseHas('posts', [
            'slug' => 'choosing-a-website-developer-in-ghana',
            'status' => 'draft',
        ]);
    }

    public function test_creating_a_post_generates_an_excerpt_and_reading_time_when_omitted(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'A Long Article',
            'slug' => 'a-long-article',
            'content' => $this->blocks(str_repeat('word ', 450)),
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $post = Post::where('slug', 'a-long-article')->firstOrFail();
        $this->assertNotEmpty($post->excerpt);
        $this->assertGreaterThanOrEqual(2, $post->reading_time);
    }

    public function test_publishing_a_post_without_a_date_publishes_immediately(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'Published Now',
            'slug' => 'published-now',
            'content' => $this->blocks(),
            'author_id' => $author->id,
            'status' => 'published',
        ]);

        $post = Post::where('slug', 'published-now')->firstOrFail();
        $this->assertTrue($post->isLive());
    }

    public function test_a_future_published_at_makes_a_post_scheduled_not_live(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'Scheduled Post',
            'slug' => 'scheduled-post',
            'content' => $this->blocks(),
            'author_id' => $author->id,
            'status' => 'published',
            'published_at' => now()->addWeek()->format('Y-m-d\TH:i'),
        ]);

        $post = Post::where('slug', 'scheduled-post')->firstOrFail();
        $this->assertTrue($post->isScheduled());
        $this->assertFalse($post->isLive());
    }

    public function test_duplicate_slugs_are_rejected(): void
    {
        Post::factory()->create(['slug' => 'existing-slug']);
        $author = $this->admin();

        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'Another Post',
            'slug' => 'existing-slug',
            'content' => $this->blocks(),
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_creating_a_post_assigns_the_author_a_slug(): void
    {
        $author = $this->admin();
        $this->assertNull($author->fresh()->slug);

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'Author Slug Test',
            'slug' => 'author-slug-test',
            'content' => $this->blocks(),
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $this->assertNotNull($author->fresh()->slug);
    }

    public function test_category_and_tags_are_persisted(): void
    {
        $author = $this->admin();
        $category = PostCategory::factory()->create();
        $tagOne = PostTag::factory()->create();
        $tagTwo = PostTag::factory()->create();

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'Taxonomy Test',
            'slug' => 'taxonomy-test',
            'content' => $this->blocks(),
            'author_id' => $author->id,
            'post_category_id' => $category->id,
            'tag_ids' => [$tagOne->id, $tagTwo->id],
            'status' => 'draft',
        ]);

        $post = Post::where('slug', 'taxonomy-test')->firstOrFail();
        $this->assertSame($category->id, $post->post_category_id);
        $this->assertCount(2, $post->tags);
    }

    public function test_seo_fields_are_persisted(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'SEO Test',
            'slug' => 'seo-test',
            'content' => $this->blocks(),
            'author_id' => $author->id,
            'status' => 'draft',
            'seo' => ['title' => 'A Custom SEO Title', 'description' => 'A custom meta description.'],
        ]);

        $post = Post::where('slug', 'seo-test')->firstOrFail();
        $this->assertSame('A Custom SEO Title', $post->seo->title);
    }

    public function test_featured_flag_can_be_toggled_on_update(): void
    {
        $post = Post::factory()->create(['is_featured' => false, 'author_id' => $this->admin()->id]);

        $this->actingAs($this->superAdmin())->put("/portal/admin/blog/posts/{$post->slug}", [
            'title' => $post->title,
            'slug' => $post->slug,
            'content' => $post->content,
            'author_id' => $post->author_id,
            'status' => 'draft',
            'is_featured' => true,
        ]);

        $this->assertTrue($post->fresh()->is_featured);
    }

    public function test_a_malformed_block_is_dropped_not_fatal(): void
    {
        $author = $this->admin();

        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'Malformed Block Test',
            'slug' => 'malformed-block-test',
            'content' => [
                ['type' => 'not-a-real-block', 'data' => ['whatever' => 'value']],
                ['type' => 'paragraph', 'data' => ['html' => '<p>Real content survives.</p>']],
            ],
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $response->assertRedirect('/portal/admin/blog/posts');
        $post = Post::where('slug', 'malformed-block-test')->firstOrFail();
        $this->assertCount(1, $post->content);
        $this->assertSame('paragraph', $post->content[0]['type']);
    }

    public function test_a_script_tag_in_a_paragraph_is_stripped(): void
    {
        $author = $this->admin();

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/posts', [
            'title' => 'XSS Test',
            'slug' => 'xss-test',
            'content' => [
                ['type' => 'paragraph', 'data' => ['html' => '<p>Safe text<script>alert(1)</script></p>']],
            ],
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        $post = Post::where('slug', 'xss-test')->firstOrFail();
        $this->assertStringNotContainsString('<script>', $post->content[0]['data']['html']);
    }

    public function test_an_admin_can_delete_a_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs($this->admin())->delete("/portal/admin/blog/posts/{$post->slug}")->assertRedirect();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_a_developer_cannot_delete_a_post(): void
    {
        $post = Post::factory()->create();

        $this->actingAs($this->developer())->delete("/portal/admin/blog/posts/{$post->slug}")->assertForbidden();

        $this->assertDatabaseHas('posts', ['id' => $post->id]);
    }

    public function test_categories_and_tags_management_is_gated_the_same_way(): void
    {
        $this->actingAs($this->developer())->post('/portal/admin/blog/categories', [
            'name' => 'Web Design',
            'slug' => 'web-design',
        ])->assertForbidden();

        $this->actingAs($this->superAdmin())->post('/portal/admin/blog/categories', [
            'name' => 'Web Design',
            'slug' => 'web-design',
        ])->assertRedirect();

        $this->assertDatabaseHas('post_categories', ['slug' => 'web-design']);
    }
}
