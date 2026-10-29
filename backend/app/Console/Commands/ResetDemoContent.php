<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Order;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Support\Demo\DemoMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Wipes and rebuilds the live demo back to its known-good starting state
 * (M17.2 §10) — internal use only (SSH/cron), never exposed through any
 * route or UI button, and a no-op outside demo mode as an extra
 * safeguard. A dedicated demo install has no content in these tables
 * that isn't demo content, so this clears every domain `demo:content`
 * owns (clients, projects and everything under them, products, orders,
 * inquiries, blog posts) and reseeds — undoing anything a visitor did
 * during a browsing session (submitted a request, edited a draft post,
 * etc.) without touching users, roles, licensing, or platform settings.
 * Every foreign key these tables hold is nullOnDelete, so the wipe order
 * below doesn't matter for referential integrity.
 */
class ResetDemoContent extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Wipe and rebuild the live demo back to its known-good starting state.';

    public function handle(): int
    {
        if (! DemoMode::enabled()) {
            $this->info('DEMO_MODE is not enabled — refusing to run.');

            return self::SUCCESS;
        }

        DB::transaction(function () {
            Order::query()->delete();
            ContactSubmission::query()->delete();
            Project::query()->delete();
            Product::query()->delete();
            ProductCategory::query()->delete();
            Post::query()->delete();
            PostCategory::query()->delete();
            PostTag::query()->delete();
            Client::query()->delete();
        });

        $this->call('demo:accounts');
        $this->call('demo:content');

        $this->info('Demo content reset to its known-good starting state.');

        return self::SUCCESS;
    }
}
