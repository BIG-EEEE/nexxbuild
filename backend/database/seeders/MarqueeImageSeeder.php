<?php

namespace Database\Seeders;

use App\Models\MarqueeImage;
use Illuminate\Database\Seeder;

/**
 * Real portfolio/screenshot images from the studio's existing site,
 * downloaded and self-hosted under public/images/marquee — not hotlinked
 * to the other domain, and not placeholder/stock imagery.
 */
class MarqueeImageSeeder extends Seeder
{
    private const IMAGES = [
        ['path' => '/images/marquee/marquee-1.png', 'alt_text' => 'Portfolio project screenshot', 'order' => 0],
        ['path' => '/images/marquee/marquee-2.png', 'alt_text' => 'Portfolio project screenshot', 'order' => 1],
        ['path' => '/images/marquee/marquee-3.png', 'alt_text' => 'Portfolio project screenshot', 'order' => 2],
        ['path' => '/images/marquee/marquee-4.png', 'alt_text' => 'Portfolio project screenshot', 'order' => 3],
        ['path' => '/images/marquee/marquee-5.png', 'alt_text' => 'Portfolio project screenshot', 'order' => 4],
        ['path' => '/images/marquee/marquee-6.png', 'alt_text' => 'Portfolio project screenshot', 'order' => 5],
        ['path' => '/images/marquee/marquee-7.jpg', 'alt_text' => 'Portfolio project screenshot', 'order' => 6],
        ['path' => '/images/marquee/marquee-8.png', 'alt_text' => 'Portfolio project screenshot', 'order' => 7],
    ];

    public function run(): void
    {
        foreach (self::IMAGES as $image) {
            MarqueeImage::updateOrCreate(['path' => $image['path']], $image + ['is_active' => true]);
        }
    }
}
