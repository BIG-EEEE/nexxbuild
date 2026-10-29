<?php

namespace Tests\Feature\Seeders;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * Regression coverage for the M5 data-correction bug: "KMD Reels Pro" and
 * "KMD Onboarding Flow" were incorrectly seeded as KMD-owned products in M3
 * and must never reappear, and the real portfolio projects from
 * gravatar.com/emmanueloti must be seeded with their verified external URLs.
 */
class ProjectSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_projects_never_include_the_removed_fake_products(): void
    {
        Artisan::call('db:seed');

        $this->assertDatabaseMissing('projects', ['name' => 'KMD Reels Pro']);
        $this->assertDatabaseMissing('projects', ['name' => 'KMD Onboarding Flow']);
    }

    public function test_seeded_portfolio_projects_carry_their_verified_external_urls(): void
    {
        Artisan::call('db:seed');

        $expected = [
            'emergent-payments-africa' => 'https://emergentafrica.com',
            'restrohq' => 'https://e-data.shop',
            'restropos' => 'https://restrohq.org',
            'destiny-travel-consult' => 'https://destinytravelconsult.com',
            'eduguard-portal' => 'https://p1.e-data.shop/portal',
            'societyhub-pro' => 'https://df.e-data.shop',
        ];

        foreach ($expected as $slug => $externalUrl) {
            $this->assertDatabaseHas('projects', ['slug' => $slug, 'external_url' => $externalUrl]);
        }
    }

    public function test_seeded_portfolio_projects_do_not_claim_a_client_relationship(): void
    {
        Artisan::call('db:seed');

        // Neutral portfolio projects (not KMD-owned, not KMD-led) must never
        // be seeded with a client_id — that would imply an unverified
        // agency-client relationship the M5 brief explicitly forbids.
        $portfolioSlugs = ['restropos', 'destiny-travel-consult', 'eduguard-portal', 'societyhub-pro'];

        $this->assertSame(
            0,
            Project::query()->whereIn('slug', $portfolioSlugs)->whereNotNull('client_id')->count()
        );
    }
}
