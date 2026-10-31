<?php

namespace Tests\Feature\Public;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M13 §11/§12 — the `seo` prop a post's Show page renders, built via the
 * same HasSeo::seoPayload() every other public entity already uses.
 */
class BlogSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_seo_falls_back_to_the_post_title_and_excerpt(): void
    {
        $post = Post::factory()->published()->create([
            'title' => 'Fallback Title',
            'excerpt' => 'Fallback excerpt used as the meta description.',
        ]);

        $this->get("/blog/{$post->slug}")
            ->assertInertia(fn ($page) => $page
                ->where('seo.title', 'Fallback Title')
                ->where('seo.description', 'Fallback excerpt used as the meta description.')
                ->where('seo.robots', 'index,follow'));
    }

    /**
     * A robots policy change in Settings must reach every entity that
     * hasn't set its own override — previously HasSeo hardcoded
     * "index,follow" regardless of the configured site default.
     */
    public function test_the_site_wide_robots_default_is_used_when_no_override_exists(): void
    {
        SiteSetting::current()->update(['seo_robots_default' => 'noindex,nofollow']);
        $post = Post::factory()->published()->create();

        $this->get("/blog/{$post->slug}")
            ->assertInertia(fn ($page) => $page->where('seo.robots', 'noindex,nofollow'));
    }

    public function test_an_explicit_seo_override_wins_over_the_fallback(): void
    {
        $post = Post::factory()->published()->create(['title' => 'Original Title']);
        $post->seo()->create(['title' => 'Overridden SEO Title', 'description' => 'Overridden description.']);

        $this->get("/blog/{$post->slug}")
            ->assertInertia(fn ($page) => $page
                ->where('seo.title', 'Overridden SEO Title')
                ->where('seo.description', 'Overridden description.'));
    }

    public function test_a_canonical_override_is_respected(): void
    {
        $post = Post::factory()->published()->create();
        $post->seo()->create(['canonical_url' => 'https://example.com/canonical-source']);

        $this->get("/blog/{$post->slug}")
            ->assertInertia(fn ($page) => $page->where('seo.canonical', 'https://example.com/canonical-source'));
    }

    public function test_the_og_image_falls_back_to_the_featured_image(): void
    {
        $post = Post::factory()->published()->create(['featured_image' => '/images/blog/example.jpg']);

        $this->get("/blog/{$post->slug}")
            ->assertInertia(fn ($page) => $page->where('seo.image', '/images/blog/example.jpg'));
    }

    public function test_the_category_archive_has_its_own_seo_payload(): void
    {
        $category = PostCategory::factory()->create(['name' => 'Web Design']);
        $category->seo()->create(['title' => 'Web Design Articles', 'description' => 'Everything on web design.']);

        $this->get("/blog/category/{$category->slug}")
            ->assertInertia(fn ($page) => $page
                ->where('seo.title', 'Web Design Articles')
                ->where('seo.description', 'Everything on web design.'));
    }

    public function test_the_show_page_receives_the_structured_block_array(): void
    {
        $post = Post::factory()->published()->create([
            'content' => [
                ['id' => 'b1', 'type' => 'heading', 'data' => ['level' => 2, 'text' => 'A Heading']],
            ],
        ]);

        $this->get("/blog/{$post->slug}")
            ->assertInertia(fn ($page) => $page->where('post.content', function ($blocks) {
                $this->assertSame('heading', $blocks[0]['type']);
                $this->assertSame('A Heading', $blocks[0]['data']['text']);

                return true;
            }));
    }
}
