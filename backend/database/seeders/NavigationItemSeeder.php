<?php

namespace Database\Seeders;

use App\Models\NavigationItem;
use Illuminate\Database\Seeder;

/**
 * The real header/footer links already established in M5's hardcoded
 * NAV_ITEMS/STUDIO_LINKS arrays — moved into admin-managed content (M6
 * §7/§8). Without this, a fresh install renders an empty navigation menu,
 * since Navigation.tsx/Footer.tsx now read exclusively from the database.
 * Pricing added in M7 §9.
 */
class NavigationItemSeeder extends Seeder
{
    private const ITEMS = [
        ['label' => 'Work', 'href' => '/work', 'group' => 'primary', 'order' => 0],
        ['label' => 'Services', 'href' => '/services', 'group' => 'primary', 'order' => 1],
        ['label' => 'Pricing', 'href' => '/pricing', 'group' => 'primary', 'order' => 2],
        ['label' => 'Products', 'href' => '/shop', 'group' => 'primary', 'order' => 3],
        ['label' => 'About', 'href' => '/about', 'group' => 'primary', 'order' => 4],
        ['label' => 'Work', 'href' => '/work', 'group' => 'footer', 'order' => 0],
        ['label' => 'Services', 'href' => '/services', 'group' => 'footer', 'order' => 1],
        ['label' => 'Pricing', 'href' => '/pricing', 'group' => 'footer', 'order' => 2],
        ['label' => 'Products', 'href' => '/shop', 'group' => 'footer', 'order' => 3],
        ['label' => 'About', 'href' => '/about', 'group' => 'footer', 'order' => 4],
    ];

    public function run(): void
    {
        foreach (self::ITEMS as $item) {
            NavigationItem::updateOrCreate(
                ['label' => $item['label'], 'group' => $item['group']],
                $item + ['is_active' => true, 'is_external' => false, 'open_in_new_tab' => false]
            );
        }
    }
}
