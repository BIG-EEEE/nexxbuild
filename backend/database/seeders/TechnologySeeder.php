<?php

namespace Database\Seeders;

use App\Models\Technology;
use Illuminate\Database\Seeder;

/**
 * The studio capability wall (M3 §13) groups these by purpose rather than
 * dumping a logo grid — `category` drives that grouping. Every entry here is
 * a technology KMD can actually support; nothing is listed for show.
 */
class TechnologySeeder extends Seeder
{
    private const TECHNOLOGIES = [
        // Build
        ['slug' => 'wordpress', 'name' => 'WordPress', 'icon' => 'wordpress', 'category' => 'Build'],
        ['slug' => 'laravel', 'name' => 'Laravel', 'icon' => 'laravel', 'category' => 'Build'],
        ['slug' => 'react', 'name' => 'React', 'icon' => 'react', 'category' => 'Build'],
        ['slug' => 'typescript', 'name' => 'TypeScript', 'icon' => 'typescript', 'category' => 'Build'],
        ['slug' => 'php', 'name' => 'PHP', 'icon' => 'php', 'category' => 'Build'],
        ['slug' => 'javascript', 'name' => 'JavaScript', 'icon' => 'javascript', 'category' => 'Build'],
        ['slug' => 'html', 'name' => 'HTML', 'icon' => 'html5', 'category' => 'Build'],
        ['slug' => 'css', 'name' => 'CSS', 'icon' => 'css', 'category' => 'Build'],
        ['slug' => 'mysql', 'name' => 'MySQL', 'icon' => 'mysql', 'category' => 'Build'],
        ['slug' => 'acf', 'name' => 'ACF', 'icon' => null, 'category' => 'Build'],

        // Design
        ['slug' => 'figma', 'name' => 'Figma', 'icon' => 'figma', 'category' => 'Design'],
        ['slug' => 'elementor', 'name' => 'Elementor', 'icon' => null, 'category' => 'Design'],
        ['slug' => 'tailwind-css', 'name' => 'Tailwind CSS', 'icon' => 'tailwindcss', 'category' => 'Design'],

        // Commerce
        ['slug' => 'woocommerce', 'name' => 'WooCommerce', 'icon' => 'woocommerce', 'category' => 'Commerce'],
        ['slug' => 'paystack', 'name' => 'Paystack', 'icon' => null, 'category' => 'Commerce'],
        ['slug' => 'stripe', 'name' => 'Stripe', 'icon' => 'stripe', 'category' => 'Commerce'],

        // Growth
        ['slug' => 'rank-math', 'name' => 'Rank Math', 'icon' => null, 'category' => 'Growth'],
        ['slug' => 'automation-apis', 'name' => 'Automation APIs', 'icon' => null, 'category' => 'Growth'],
    ];

    public function run(): void
    {
        foreach (self::TECHNOLOGIES as $technology) {
            Technology::updateOrCreate(['slug' => $technology['slug']], $technology);
        }
    }
}
