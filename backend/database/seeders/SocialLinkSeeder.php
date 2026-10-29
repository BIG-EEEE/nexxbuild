<?php

namespace Database\Seeders;

use App\Models\SocialLink;
use Illuminate\Database\Seeder;

/**
 * Real, verified profile links sourced from gravatar.com/emmanueloti (M5
 * §23), moved from the now-deleted resources/js/data/social.ts into
 * admin-managed content (M6 §6). No follower counts, nothing invented.
 */
class SocialLinkSeeder extends Seeder
{
    private const LINKS = [
        ['label' => 'GitHub', 'url' => 'https://github.com/BIG-EEEE', 'icon' => 'github', 'order' => 0],
        ['label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/emmanuel-oti', 'icon' => null, 'order' => 1],
        ['label' => 'X', 'url' => 'https://x.com/kwesi_digital', 'icon' => 'x', 'order' => 2],
        ['label' => 'TikTok', 'url' => 'https://tiktok.com/@kwesimoore_digital', 'icon' => 'tiktok', 'order' => 3],
    ];

    public function run(): void
    {
        foreach (self::LINKS as $link) {
            SocialLink::updateOrCreate(['label' => $link['label']], $link + ['is_active' => true]);
        }
    }
}
