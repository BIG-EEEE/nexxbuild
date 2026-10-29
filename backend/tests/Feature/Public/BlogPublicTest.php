<?php

namespace Tests\Feature\Public;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M13 §1/§9/§30 — the same public-visibility posture already proven for
 * Project/Product: a draft or future-dated post is never reachable, even
 * by a direct link to its exact slug.
 */
class BlogPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_index_lists_published_posts(): void
    {
        // A lone post is picked up as the "featured" slot (no flagged
        // posts to prefer), so it's asserted there rather than in the
        // regular grid — see the two-post variant below for that path.
        $post = Post::factory()->published()->create(['title' => 'Findable Published Post']);

        $this->get('/blog')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Blog/Index')
                ->where('featured.slug', $post->slug));
    }

    public function test_the_index_grid_lists_posts_beyond_the_featured_one(): void
    {
        $featured = Post::factory()->published()->featured()->create(['published_at' => now()->subDay()]);
        $other = Post::factory()->published()->create(['published_at' => now()->subDays(2)]);

        $this->get('/blog')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('featured.slug', $featured->slug)
                ->where('posts.data.0.slug', $other->slug));
    }

    public function test_the_index_never_lists_drafts(): void
    {
        Post::factory()->create(['status' => 'draft', 'title' => 'Draft Post']);

        $this->get('/blog')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('posts.data', 0)->where('featured', null));
    }

    public function test_the_index_never_lists_scheduled_posts(): void
    {
        Post::factory()->scheduled()->create(['title' => 'Scheduled Post']);

        $this->get('/blog')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('posts.data', 0));
    }

    public function test_a_published_post_is_reachable_by_slug(): void
    {
        $post = Post::factory()->published()->create(['slug' => 'a-real-published-post']);

        $this->get('/blog/a-real-published-post')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Public/Blog/Show')->where('post.slug', $post->slug));
    }

    public function test_a_draft_post_404s_even_by_direct_slug(): void
    {
        Post::factory()->create(['status' => 'draft', 'slug' => 'a-secret-draft']);

        $this->get('/blog/a-secret-draft')->assertNotFound();
    }

    public function test_a_scheduled_post_404s_even_by_direct_slug(): void
    {
        Post::factory()->scheduled()->create(['slug' => 'a-future-post']);

        $this->get('/blog/a-future-post')->assertNotFound();
    }

    public function test_a_nonexistent_slug_404s(): void
    {
        $this->get('/blog/does-not-exist')->assertNotFound();
    }

    public function test_the_category_archive_only_shows_that_categorys_published_posts(): void
    {
        $categoryA = PostCategory::factory()->create(['slug' => 'web-design']);
        $categoryB = PostCategory::factory()->create(['slug' => 'ecommerce']);
        $inCategory = Post::factory()->published()->create(['post_category_id' => $categoryA->id]);
        Post::factory()->published()->create(['post_category_id' => $categoryB->id]);

        $this->get('/blog/category/web-design')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.slug', $inCategory->slug));
    }

    public function test_the_tag_archive_only_shows_posts_with_that_tag(): void
    {
        $tag = PostTag::factory()->create(['slug' => 'strategy']);
        $tagged = Post::factory()->published()->create();
        $tagged->tags()->attach($tag);
        Post::factory()->published()->create();

        $this->get('/blog/tag/strategy')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.slug', $tagged->slug));
    }

    public function test_the_author_archive_only_exposes_name_and_bio(): void
    {
        $author = User::factory()->create(['bio' => 'Builds things at KMD.']);
        $author->ensureAuthorSlug();
        Post::factory()->published()->create(['author_id' => $author->id]);

        $this->get("/blog/author/{$author->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('author.name', $author->name)
                ->where('author.bio', 'Builds things at KMD.')
                ->missing('author.email'));
    }

    public function test_related_posts_prioritise_the_same_category_and_exclude_drafts_and_self(): void
    {
        $category = PostCategory::factory()->create();
        $post = Post::factory()->published()->create(['post_category_id' => $category->id]);
        $sameCategory = Post::factory()->published()->create(['post_category_id' => $category->id]);
        Post::factory()->create(['post_category_id' => $category->id, 'status' => 'draft']);

        $this->get("/blog/{$post->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('related', function ($related) use ($sameCategory, $post) {
                $slugs = collect($related)->pluck('slug');
                $this->assertTrue($slugs->contains($sameCategory->slug));
                $this->assertFalse($slugs->contains($post->slug));

                return true;
            }));
    }

    public function test_previous_and_next_navigation_is_chronological(): void
    {
        $older = Post::factory()->published()->create(['published_at' => now()->subDays(3)]);
        $middle = Post::factory()->published()->create(['published_at' => now()->subDays(2)]);
        $newer = Post::factory()->published()->create(['published_at' => now()->subDay()]);

        $this->get("/blog/{$middle->slug}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('previous.slug', $older->slug)
                ->where('next.slug', $newer->slug));
    }

    public function test_the_rss_feed_only_contains_published_posts(): void
    {
        $published = Post::factory()->published()->create(['title' => 'Feed Visible Post']);
        Post::factory()->create(['status' => 'draft', 'title' => 'Feed Hidden Draft']);
        Post::factory()->scheduled()->create(['title' => 'Feed Hidden Scheduled']);

        $response = $this->get('/blog/feed');

        $response->assertOk();
        $response->assertSee($published->title, false);
        $response->assertDontSee('Feed Hidden Draft');
        $response->assertDontSee('Feed Hidden Scheduled');
    }

    public function test_the_sitemap_only_contains_published_posts(): void
    {
        $published = Post::factory()->published()->create(['slug' => 'sitemap-visible-post']);
        Post::factory()->create(['status' => 'draft', 'slug' => 'sitemap-hidden-draft']);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertSee("/blog/{$published->slug}", false);
        $response->assertDontSee('sitemap-hidden-draft');
    }
}
