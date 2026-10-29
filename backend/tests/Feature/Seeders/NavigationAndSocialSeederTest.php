<?php

namespace Tests\Feature\Seeders;

use App\Models\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Regression coverage for a real M6 bug: Navigation.tsx/Footer.tsx read
 * exclusively from the database now, so a fresh install without seeded
 * navigation/social rows would render a completely empty header — caught
 * during M6 verification, fixed by adding NavigationItemSeeder and
 * SocialLinkSeeder to DatabaseSeeder.
 */
class NavigationAndSocialSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fresh_seed_produces_a_non_empty_primary_navigation(): void
    {
        Artisan::call('db:seed');

        $this->assertGreaterThan(0, NavigationItem::query()->group('primary')->active()->count());

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('navigationItems'));
    }

    public function test_a_fresh_seed_produces_real_social_links(): void
    {
        Artisan::call('db:seed');

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('socialLinks', 4));
    }
}
