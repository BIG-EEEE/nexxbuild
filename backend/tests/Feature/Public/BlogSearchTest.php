<?php

namespace Tests\Feature\Public;

use App\Models\Post;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M13 §13/§37 — Blog posts are the fourth (now fifth, alongside pricing)
 * type in the existing public search modal's JSON endpoint. No dedicated
 * search page exists or is created here; this only asserts the endpoint's
 * behaviour for the new `post` type.
 */
class BlogSearchTest extends TestCase
{
    use RefreshDatabase;

    private function groupFor(array $groups, string $type): ?array
    {
        return collect($groups)->firstWhere('type', $type);
    }

    public function test_published_posts_are_searchable(): void
    {
        $post = Post::factory()->published()->create(['title' => 'Findable Search Article']);

        $response = $this->getJson('/search?q=Findable');

        $group = $this->groupFor($response->json('groups'), 'post');
        $this->assertNotNull($group);
        $this->assertSame($post->title, $group['items'][0]['title']);
        $this->assertSame("/blog/{$post->slug}", $group['items'][0]['url']);
    }

    public function test_draft_posts_are_never_searchable(): void
    {
        Post::factory()->create(['status' => 'draft', 'title' => 'Findable Draft Article']);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'post'));
    }

    public function test_scheduled_posts_are_never_searchable(): void
    {
        Post::factory()->scheduled()->create(['title' => 'Findable Scheduled Article']);

        $response = $this->getJson('/search?q=Findable');

        $this->assertNull($this->groupFor($response->json('groups'), 'post'));
    }

    public function test_the_post_result_type_is_labelled_post(): void
    {
        Post::factory()->published()->create(['title' => 'Findable Typed Article']);

        $response = $this->getJson('/search?q=Findable');

        $types = collect($response->json('groups'))->pluck('type');
        $this->assertTrue($types->contains('post'));
    }

    public function test_other_search_result_types_are_not_affected_by_blog_posts(): void
    {
        Service::factory()->create(['name' => 'Findable Service', 'status' => 'published']);
        Product::factory()->create(['name' => 'Findable Product', 'is_active' => true, 'purchase_enabled' => true]);
        Post::factory()->published()->create(['title' => 'Findable Article']);

        $response = $this->getJson('/search?q=Findable');

        $types = collect($response->json('groups'))->pluck('type');
        $this->assertTrue($types->contains('service'));
        $this->assertTrue($types->contains('product'));
        $this->assertTrue($types->contains('post'));
    }
}
