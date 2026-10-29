<?php

namespace Database\Seeders;

use App\Models\PricingCategory;
use Illuminate\Database\Seeder;

/**
 * Mirrors the real M3 service taxonomy rather than inventing a separate
 * marketing category system (M7 §4/§29) — Super Admin can add/reorder more
 * later. No plans are seeded alongside these; real prices are a business
 * decision only the studio owner can make (M7 §2/§28).
 */
class PricingCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['slug' => 'websites', 'name' => 'Websites & Digital Experiences', 'description' => 'WordPress and custom-built sites.', 'order' => 0],
        ['slug' => 'ecommerce', 'name' => 'E-commerce', 'description' => 'WooCommerce and custom storefronts.', 'order' => 1],
        ['slug' => 'custom-systems', 'name' => 'Custom Systems & Web Applications', 'description' => 'Laravel/React builds, internal tools, automation.', 'order' => 2],
        ['slug' => 'wordpress-engineering', 'name' => 'WordPress Engineering', 'description' => 'Plugin work, migrations, performance and maintenance.', 'order' => 3],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            PricingCategory::updateOrCreate(['slug' => $category['slug']], $category + ['is_active' => true]);
        }
    }
}
