<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

/**
 * The web app manifest has to be generated, not a static file — every
 * install of this product carries its own customer's brand name and
 * uploaded logo/favicon (SiteSetting), and a static manifest.webmanifest
 * would hardcode this studio's own branding into every reseller's PWA
 * install prompt.
 */
class ManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        // Same posture as app.blade.php / HandleInertiaRequests: the
        // browser requests this the moment it sees the <link rel="manifest">
        // tag, which renders on every page including the installer's own
        // — before a database exists to read SiteSetting from.
        try {
            $settings = SiteSetting::current();
        } catch (\Throwable) {
            $settings = (object) [
                'brand_name' => config('app.name', 'Laravel'),
                'short_name' => null,
                'favicon_path' => null,
                'logo_path' => null,
                'default_theme' => 'dark',
                'accent_color' => '#ffa600',
            ];
        }

        $icon = $settings->favicon_path ?: $settings->logo_path;

        $icons = $icon
            ? [
                ['src' => $icon, 'sizes' => 'any', 'type' => $this->guessMimeType($icon), 'purpose' => 'any'],
            ]
            : [
                ['src' => '/favicon.ico', 'sizes' => '48x48', 'type' => 'image/x-icon'],
            ];

        return response()->json([
            'name' => $settings->brand_name,
            'short_name' => $settings->short_name ?: $settings->brand_name,
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => $settings->default_theme === 'light' ? '#fafafa' : '#0f0f11',
            'theme_color' => $settings->accent_color ?: '#ffa600',
            'icons' => $icons,
        ])->header('Content-Type', 'application/manifest+json');
    }

    private function guessMimeType(string $path): string
    {
        return match (pathinfo($path, PATHINFO_EXTENSION)) {
            'png' => 'image/png',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'image/x-icon',
        };
    }
}
