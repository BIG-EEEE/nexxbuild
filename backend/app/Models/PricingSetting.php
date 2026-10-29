<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<int, int>|null $faq_ids
 * @property array<int, string>|null $enabled_currencies
 * @property-read SeoMeta|null $seo
 */
#[Fillable([
    'hero_eyebrow', 'hero_heading', 'hero_subtext',
    'decision_heading', 'decision_copy',
    'custom_heading', 'custom_copy', 'custom_cta_label', 'custom_cta_href',
    'faq_ids', 'default_currency', 'enabled_currencies',
])]
class PricingSetting extends Model
{
    use HasSeo;

    protected function casts(): array
    {
        return [
            'faq_ids' => 'array',
            'enabled_currencies' => 'array',
        ];
    }

    /**
     * The single pricing-settings row, created with sensible real-world
     * defaults on first access (M7 §14) — same singleton pattern as
     * SiteSetting/HomepageSetting.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'hero_eyebrow' => 'Pricing',
            'hero_heading' => 'Work built to fit the project, not the other way around.',
            'hero_subtext' => "Entry packages that don't cut corners, and custom engagements for whatever a bigger project actually needs.",
            'decision_heading' => 'Not sure what you need?',
            'decision_copy' => "Every package below is a starting point, not a ceiling — tell us what you're building and we'll tell you honestly which one fits, or whether it needs a custom quote.",
            'custom_heading' => 'Have something more complex?',
            'custom_copy' => "Larger redesigns, custom software, AI/system integrations, and multi-phase engagements are scoped individually — tell us what you're building.",
            'custom_cta_label' => 'Start a conversation',
            'custom_cta_href' => '/contact',
            'default_currency' => 'GHS',
            'enabled_currencies' => ['GHS', 'USD'],
        ]);
    }
}
