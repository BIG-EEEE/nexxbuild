<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Technology;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Real, verified portfolio items only (M5 §4/§42) — sourced from the
 * verified public Gravatar profile (gravatar.com/emmanueloti) plus what was
 * already established in this codebase. `featured_image` stays null across
 * the board: no real project photography exists in the repo, and a
 * placeholder stock image would be exactly the manufactured credibility
 * M4 §7 / M5 §42 rule out. Neither is `technologies` guessed for the four
 * newly-added projects below — no verified stack exists for them, so the
 * relation is simply left empty rather than inferred.
 *
 * IMPORTANT — these are portfolio projects, not KMD-owned products (M5 §5).
 * Summaries stay neutral ("a landing page for…", "a dashboard for…") and
 * `role`/deeper narrative fields are left null wherever the specific nature
 * of KMD's engagement isn't independently verified — the same "omit rather
 * than invent" discipline M4 already established for Emergent/RestroHQ.
 */
class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $websiteRedesign = ProjectCategory::where('slug', 'website-redesign')->first();
        $saasLandingPage = ProjectCategory::where('slug', 'saas-landing-page')->first();
        $website = ProjectCategory::where('slug', 'website')->first();
        $softwarePlatform = ProjectCategory::where('slug', 'software-platform')->first();

        $websitesService = Service::where('slug', 'websites-digital-experiences')->first();
        $uiUxService = Service::where('slug', 'ui-ux-design')->first();
        $customSystemsService = Service::where('slug', 'custom-systems')->first();

        $emergent = Project::updateOrCreate(
            ['slug' => 'emergent-payments-africa'],
            [
                'name' => 'Emergent Payments Africa',
                'client_id' => null,
                'status' => 'completed',
                'is_public' => true,
                'summary' => 'A full WordPress redesign for a payments-infrastructure company — rebuilding the site to match the credibility of the platform it represents.',
                'overview' => 'Emergent Payments Africa needed a website that read as seriously as the payments infrastructure it operates. The existing site undersold the business — generic, hard to navigate, and not built to be maintained by the client\'s own team.',
                'challenge' => 'A payments-infrastructure company is judged on trust before anything else, and the existing site wasn\'t doing that job — it looked like a template, not a platform businesses could rely on.',
                'strategy' => 'A full WordPress rebuild using Elementor Pro where it earned its place: clean information architecture, a visual system that reads as credible rather than decorative, and a structure the client\'s team could update without needing a developer for every change.',
                'results' => 'A site that matches the seriousness of the platform it represents, with clear navigation built around what a prospective business partner actually needs to know first.',
                'featured_image' => null,
                'external_url' => 'https://emergentafrica.com',
                'is_featured' => true,
                'published_at' => Carbon::now()->subMonths(6),
                'order' => 0,
            ],
        );

        $emergent->categories()->sync(array_filter([$websiteRedesign?->id]));
        $emergent->technologies()->sync(Technology::whereIn('slug', ['wordpress', 'elementor'])->pluck('id'));
        $emergent->services()->sync(array_filter([$websitesService?->id]));

        $restroHQ = Project::updateOrCreate(
            ['slug' => 'restrohq'],
            [
                'name' => 'RestroHQ',
                'client_id' => null,
                'status' => 'completed',
                'is_public' => true,
                'summary' => 'A landing page for a point-of-sale platform built for restaurants — designed to make a genuinely technical product easy to understand at a glance.',
                'overview' => 'RestroHQ is a point-of-sale platform for restaurants — real technical depth, but a landing page that needed to explain it to a restaurant owner in the first few seconds, not the first few minutes.',
                'challenge' => 'A technical product for a non-technical audience is easy to over-explain and easy to under-sell — the page had to earn attention fast without flattening what the product actually does.',
                'strategy' => 'A single-scroll landing page structured around what a restaurant owner actually wants to know first — what it does, why it fits their business, and how to get started — with the technical detail available but never leading.',
                'results' => 'A landing page that explains a genuinely technical product clearly enough for a first-time visitor to understand it in one scroll.',
                'featured_image' => null,
                'external_url' => 'https://e-data.shop',
                'is_featured' => false,
                'published_at' => Carbon::now()->subMonths(3),
                'order' => 1,
            ],
        );

        $restroHQ->categories()->sync(array_filter([$saasLandingPage?->id]));
        $restroHQ->technologies()->sync(Technology::whereIn('slug', ['html', 'css', 'javascript'])->pluck('id'));
        $restroHQ->services()->sync(array_filter([$uiUxService?->id, $websitesService?->id]));

        $restroPos = Project::updateOrCreate(
            ['slug' => 'restropos'],
            [
                'name' => 'RestroPOS',
                'client_id' => null,
                'status' => 'completed',
                'is_public' => true,
                'summary' => 'SaaS point-of-sale software built for day-to-day restaurant and retail operations.',
                'featured_image' => null,
                'external_url' => 'https://restrohq.org',
                'is_featured' => false,
                'published_at' => Carbon::now()->subMonths(4),
                'order' => 2,
            ],
        );
        $restroPos->categories()->sync(array_filter([$softwarePlatform?->id]));
        $restroPos->services()->sync(array_filter([$customSystemsService?->id]));

        $destinyTravel = Project::updateOrCreate(
            ['slug' => 'destiny-travel-consult'],
            [
                'name' => 'Destiny Travel Consult',
                'client_id' => null,
                'status' => 'completed',
                'is_public' => true,
                'summary' => 'A website for a travel and documentation processing agency based in Ghana.',
                'featured_image' => null,
                'external_url' => 'https://destinytravelconsult.com',
                'is_featured' => false,
                'published_at' => Carbon::now()->subMonths(8),
                'order' => 3,
            ],
        );
        $destinyTravel->categories()->sync(array_filter([$website?->id]));
        $destinyTravel->services()->sync(array_filter([$websitesService?->id]));

        $eduGuard = Project::updateOrCreate(
            ['slug' => 'eduguard-portal'],
            [
                'name' => 'EduGuard Portal',
                'client_id' => null,
                'status' => 'completed',
                'is_public' => true,
                'summary' => 'An AI-powered dashboard for teachers and school administrators.',
                'featured_image' => null,
                'external_url' => 'https://p1.e-data.shop/portal',
                'is_featured' => false,
                'published_at' => Carbon::now()->subMonths(5),
                'order' => 4,
            ],
        );
        $eduGuard->categories()->sync(array_filter([$softwarePlatform?->id]));
        $eduGuard->services()->sync(array_filter([$customSystemsService?->id]));

        $societyHub = Project::updateOrCreate(
            ['slug' => 'societyhub-pro'],
            [
                'name' => 'SocietyHub Pro',
                'client_id' => null,
                'status' => 'completed',
                'is_public' => true,
                'summary' => 'Software for communities, NGOs and groups to manage their operations.',
                'featured_image' => null,
                'external_url' => 'https://df.e-data.shop',
                'is_featured' => false,
                'published_at' => Carbon::now()->subMonths(7),
                'order' => 5,
            ],
        );
        $societyHub->categories()->sync(array_filter([$softwarePlatform?->id]));
        $societyHub->services()->sync(array_filter([$customSystemsService?->id]));
    }
}
