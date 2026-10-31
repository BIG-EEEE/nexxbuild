<?php

namespace Database\Seeders;

use App\Models\PricingFeature;
use Illuminate\Database\Seeder;

/**
 * Real, defensible capabilities that already appear across the M3 service
 * descriptions (responsive builds, SEO-ready structure, performance work,
 * handoff documentation) — not invented product-spec numbers like "10
 * pages" or "5 revisions" that would imply a real package that doesn't yet
 * exist (M7 §2/§28). Super Admin attaches these to real plans as they're
 * defined.
 */
class PricingFeatureSeeder extends Seeder
{
    private const FEATURES = [
        ['name' => 'Responsive design', 'description' => 'Built and tested across mobile, tablet and desktop.', 'icon' => 'Smartphone', 'group' => 'Design', 'order' => 0],
        ['name' => 'Custom UI, not a template', 'description' => 'Designed around the actual content and user journey.', 'icon' => 'Palette', 'group' => 'Design', 'order' => 1],
        ['name' => 'SEO-ready structure', 'description' => 'Clean markup and metadata foundations from the first commit.', 'icon' => 'Search', 'group' => 'Engineering', 'order' => 2],
        ['name' => 'Performance optimization', 'description' => 'Considered during the build, not bolted on after.', 'icon' => 'Gauge', 'group' => 'Engineering', 'order' => 3],
        ['name' => 'WordPress & Elementor build', 'description' => null, 'icon' => 'Globe', 'group' => 'Engineering', 'order' => 4],
        ['name' => 'Custom software / web app build', 'description' => 'Laravel and React where WordPress isn\'t the right tool.', 'icon' => 'Code2', 'group' => 'Engineering', 'order' => 5],
        ['name' => 'E-commerce setup', 'description' => 'WooCommerce or a custom storefront.', 'icon' => 'ShoppingCart', 'group' => 'Engineering', 'order' => 6],
        ['name' => 'AI / automation integration', 'description' => null, 'icon' => 'Bot', 'group' => 'Engineering', 'order' => 7],
        ['name' => 'Handoff documentation', 'description' => 'Something your own team can actually maintain.', 'icon' => 'FileText', 'group' => 'Support', 'order' => 8],
        ['name' => 'Post-launch support window', 'description' => null, 'icon' => 'Headphones', 'group' => 'Support', 'order' => 9],
        ['name' => 'Direct access to the person building it', 'description' => 'No account manager relay.', 'icon' => 'MessageSquare', 'group' => 'Support', 'order' => 10],
    ];

    public function run(): void
    {
        foreach (self::FEATURES as $feature) {
            PricingFeature::updateOrCreate(['name' => $feature['name']], $feature);
        }
    }
}
