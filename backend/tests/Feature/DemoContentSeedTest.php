<?php

namespace Tests\Feature;

use App\Models\ContactSubmission;
use App\Models\Media;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectMilestone;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Portal\PortalTestCase;

class DemoContentSeedTest extends PortalTestCase
{
    protected function tearDown(): void
    {
        config(['demo.enabled' => false]);

        parent::tearDown();
    }

    public function test_the_seed_command_is_a_no_op_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);

        Artisan::call('demo:content');

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_the_seed_command_populates_every_content_area(): void
    {
        config(['demo.enabled' => true]);
        Storage::fake('public');

        Artisan::call('demo:content');

        $this->assertGreaterThanOrEqual(6, Product::query()->count());
        $this->assertGreaterThanOrEqual(6, Project::query()->count());
        $this->assertGreaterThanOrEqual(20, ProjectMilestone::query()->count());
        $this->assertGreaterThanOrEqual(3, Order::query()->count());
        $this->assertGreaterThanOrEqual(5, ContactSubmission::query()->count());
        $this->assertGreaterThanOrEqual(4, Post::query()->where('status', 'published')->count());

        $this->assertTrue(ContactSubmission::query()->where('status', 'won')->exists());
        $this->assertTrue(Order::query()->where('payment_status', 'paid')->exists());

        // The demo images are KMD marketing pictures that were NOT copied into the NexxBuild backend
        // (docs/M5-KMD-SOURCE-PROVENANCE.md). Without them the seeder simply has no media to import.
        if (is_file(public_path('images/services/wordpress-development.jpg'))) {
            $this->assertGreaterThan(0, Media::query()->count());
            $media = Media::query()->first();
            Storage::disk('public')->assertExists(str_replace('/storage/', '', $media->path));
        } else {
            $this->assertSame(0, Media::query()->count());
        }
    }

    public function test_seeded_orders_use_the_demo_payment_provider_never_a_real_one(): void
    {
        config(['demo.enabled' => true]);
        Storage::fake('public');

        Artisan::call('demo:content');

        $this->assertSame(0, Order::query()->whereNotIn('payment_provider', ['demo'])->count());
    }

    public function test_seeded_blog_posts_contain_real_block_content_with_resolved_related_ids(): void
    {
        config(['demo.enabled' => true]);
        Storage::fake('public');

        Artisan::call('demo:content');

        $post = Post::query()->where('slug', 'inside-a-woocommerce-storefront-build')->firstOrFail();
        $relatedBlock = collect($post->content)->firstWhere('type', 'related_products');

        $this->assertNotNull($relatedBlock);
        $this->assertNotEmpty($relatedBlock['data']['product_ids']);
        $this->assertContainsOnly('integer', $relatedBlock['data']['product_ids']);
    }

    public function test_running_the_seed_command_twice_does_not_duplicate_records(): void
    {
        config(['demo.enabled' => true]);
        Storage::fake('public');

        Artisan::call('demo:content');
        $firstCount = Project::query()->count();

        Artisan::call('demo:content');
        $secondCount = Project::query()->count();

        $this->assertSame($firstCount, $secondCount);
    }
}
