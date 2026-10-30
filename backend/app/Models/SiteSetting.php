<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\NotifiesFrontend;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'brand_name', 'short_name', 'logo_path', 'dark_logo_path', 'mark_path', 'dark_mark_path', 'favicon_path',
    'tagline', 'company_description', 'sales_email', 'secondary_phone',
    'accent_color', 'default_theme', 'allow_theme_toggle',
    'footer_text', 'footer_copyright',
    'contact_email', 'contact_phone', 'contact_whatsapp', 'contact_location', 'contact_availability_text',
    'seo_default_title', 'seo_default_description', 'seo_default_og_image', 'seo_robots_default',
    // Whether AI model-training crawlers may read the site (Admin > SEO & AI search).
    'seo_ai_training',
    // M14 — status page / docs configuration, kept on the same
    // single-row platform-identity settings record rather than a new
    // SystemSetting table (installer + /status both read this).
    'status_page_enabled', 'docs_url',
    'status_support_title', 'status_support_description', 'status_support_link',
    // M14 — Coming Soon / maintenance mode: a public-availability toggle,
    // not a second branding system.
    'coming_soon_enabled', 'coming_soon_headline', 'coming_soon_message',
    'coming_soon_launch_at', 'coming_soon_cta_label', 'coming_soon_cta_url',
    // Google Analytics 4 — not a secret (a measurement ID is visible in
    // every pageview request the browser makes), so it lives here rather
    // than in an encrypted settings table like GoogleAuthSetting/RecaptchaSetting.
    'ga4_enabled', 'ga4_measurement_id',
])]
class SiteSetting extends Model
{
    use FlushesContentCache, NotifiesFrontend;

    /** @return list<string> The brand pictures and contact details feed the website's header, footer and metadata. */
    public function frontendTags(): array
    {
        return ['site'];
    }

    /** Container key holding this request's settings row (see current()). */
    private const CURRENT = 'site-settings.current';

    protected static function booted(): void
    {
        $forget = static fn () => app()->forgetInstance(self::CURRENT);
        static::saved($forget);
        static::deleted($forget);
    }

    protected function casts(): array
    {
        return [
            'allow_theme_toggle' => 'boolean',
            'seo_ai_training' => 'boolean',
            'status_page_enabled' => 'boolean',
            'coming_soon_enabled' => 'boolean',
            'coming_soon_launch_at' => 'date',
            'ga4_enabled' => 'boolean',
        ];
    }

    /**
     * The single settings row, created on first access with the real KMD
     * defaults (M6 §17: a fresh install must still produce a complete KMD
     * site) — every consumer calls this instead of querying the table.
     *
     * Read once per request: the layout, middleware, SEO head and shared
     * Inertia props all call this, and each call used to be its own query.
     * The copy lives in the container, so it never outlives the request,
     * and any save drops it (see booted()) so a change is seen at once.
     */
    public static function current(): self
    {
        $app = app();
        if ($app->bound(self::CURRENT)) {
            return $app->make(self::CURRENT);
        }

        $settings = self::query()->firstOrCreate([], [
            // NexxBuild values (frontend/src/config/site.ts). No postal address, WhatsApp number or
            // social profile is set here: none has been supplied, and none is invented.
            'brand_name' => 'NexxBuild',
            'short_name' => 'NexxBuild',
            'tagline' => "Built for What's Next.",
            'company_description' => 'NexxBuild designs and builds websites, WordPress and e-commerce, custom software, mobile apps and business automation.',
            'accent_color' => '#D5F36B',
            'default_theme' => 'dark',
            'allow_theme_toggle' => true,
            'footer_text' => 'NexxBuild designs and builds websites, WordPress and e-commerce, custom software, mobile apps and business automation.',
            'contact_email' => 'enquiries@nexxbuild.org',
            'seo_default_description' => 'NexxBuild designs and builds websites, WordPress and e-commerce, custom software, mobile apps and business automation.',
            'seo_robots_default' => 'index,follow',
        ]);

        // A just-created row lacks the columns' database defaults
        // (status_page_enabled and friends); reload it once so the copy
        // kept for this request matches what a fresh query returns.
        if ($settings->wasRecentlyCreated) {
            $settings->refresh();
        }

        $app->instance(self::CURRENT, $settings);

        return $settings;
    }
}
