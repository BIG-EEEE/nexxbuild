<?php

namespace Database\Seeders;

use App\Models\HomepageSetting;
use App\Models\PricingSetting;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Production-safe: roles/permissions
     * and the first Super Admin are exactly what a real deploy needs too —
     * nothing here is demo/fake data.
     */
    public function run(): void
    {
        // NexxBuild headless mode (config/cms.php): never seed KMD's own services, portfolio, social
        // links, navigation or its founder's account. Roles and the status services only; the first
        // administrator comes from `php artisan cms:provision`, and the website's content from
        // `php artisan nexxbuild:import-content`.
        if (config('cms.headless')) {
            $this->call(RolePermissionSeeder::class);
            $this->call(StatusServiceSeeder::class);
            $this->call(ContactFormSeeder::class);
            SiteSetting::current();

            return;
        }

        $this->call(RolePermissionSeeder::class);
        $this->call(TechnologySeeder::class);
        $this->call(ServiceSeeder::class);
        $this->call(FaqSeeder::class);
        $this->call(ProjectCategorySeeder::class);
        $this->call(ProjectSeeder::class);
        $this->call(MarqueeImageSeeder::class);
        $this->call(TrustItemSeeder::class);
        $this->call(SocialLinkSeeder::class);
        $this->call(NavigationItemSeeder::class);
        $this->call(PricingCategorySeeder::class);
        $this->call(PricingFeatureSeeder::class);
        $this->call(StatusServiceSeeder::class);
        $this->call(StartProjectFormSeeder::class);
        $this->call(ContactFormSeeder::class);

        // Singletons lazily self-create with real KMD defaults on first
        // access (see ::current()), but calling them here means a fresh
        // install has them immediately rather than on first request. No
        // PricingPlan rows are seeded — real prices are a business decision
        // only the studio owner can make (M7 §2/§28); /pricing renders a
        // graceful "packages are being finalized" state until plans exist.
        SiteSetting::current();
        HomepageSetting::current();
        PricingSetting::current();

        $superAdmin = User::factory()->create([
            'name' => 'Emmanuel Oti',
            'email' => 'emmanuel@kwesimooredigital.com',
        ]);
        $superAdmin->assignRole('Super Admin');
    }
}
