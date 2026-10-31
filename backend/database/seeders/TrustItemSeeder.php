<?php

namespace Database\Seeders;

use App\Models\TrustItem;
use Illuminate\Database\Seeder;

/**
 * The real "Evidence, not adjectives" proof points already established in
 * M5 — moved from a hardcoded array in TrustSystem.tsx into admin-managed
 * content (M6 §5), not new claims.
 */
class TrustItemSeeder extends Seeder
{
    private const ITEMS = [
        ['icon' => 'Package', 'name' => 'Product builder', 'description' => 'KMD develops its own WordPress plugins and digital products, not only client work.', 'order' => 0],
        ['icon' => 'Globe', 'name' => 'WordPress specialist', 'description' => 'Deep focus on WordPress, Elementor, WooCommerce and custom WordPress engineering.', 'order' => 1],
        ['icon' => 'Layers', 'name' => 'Systems thinking', 'description' => 'More than brochure websites — dashboards, portals and custom business systems too.', 'order' => 2],
        ['icon' => 'GitMerge', 'name' => 'Design + development', 'description' => 'Design and implementation run as one workflow, not a handoff between two teams.', 'order' => 3],
        ['icon' => 'Zap', 'name' => 'Performance first', 'description' => 'Performance, responsiveness and technical SEO are considered during the build, not after.', 'order' => 4],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $item) {
            TrustItem::updateOrCreate(['name' => $item['name']], $item + ['is_active' => true]);
        }
    }
}
