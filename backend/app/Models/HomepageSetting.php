<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<int, int>|null $work_project_ids
 * @property array<int, int>|null $testimonial_ids
 * @property array<int, int>|null $faq_ids
 */
#[Fillable([
    'hero_visible', 'hero_eyebrow', 'hero_headline_line_1', 'hero_headline_line_2', 'hero_supporting_copy',
    'hero_image_path', 'hero_image_alt',
    'hero_primary_cta_label', 'hero_primary_cta_href', 'hero_secondary_cta_label', 'hero_secondary_cta_href',
    'hero_recent_work_note',
    'work_visible', 'work_heading', 'work_description', 'work_count', 'work_project_ids',
    'trust_visible', 'trust_heading', 'trust_description',
    'capabilities_visible', 'process_visible', 'whykmd_visible', 'techwall_visible', 'products_visible',
    'testimonials_visible', 'testimonials_heading', 'testimonial_ids',
    'faq_visible', 'faq_heading', 'faq_ids',
    'cta_visible', 'cta_heading', 'cta_copy', 'cta_button_label', 'cta_button_href',
])]
class HomepageSetting extends Model
{
    protected function casts(): array
    {
        return [
            'hero_visible' => 'boolean',
            'work_visible' => 'boolean',
            'work_project_ids' => 'array',
            'trust_visible' => 'boolean',
            'capabilities_visible' => 'boolean',
            'process_visible' => 'boolean',
            'whykmd_visible' => 'boolean',
            'techwall_visible' => 'boolean',
            'products_visible' => 'boolean',
            'testimonials_visible' => 'boolean',
            'testimonial_ids' => 'array',
            'faq_visible' => 'boolean',
            'faq_ids' => 'array',
            'cta_visible' => 'boolean',
        ];
    }

    /**
     * The single homepage-settings row, created with the real M5 defaults
     * on first access (M6 §17) — every consumer calls this instead of
     * querying the table directly.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'hero_eyebrow' => "Hello — we're",
            'hero_headline_line_1' => 'WordPress',
            'hero_headline_line_2' => 'Software & AI',
            'hero_primary_cta_label' => 'Start a project',
            'hero_primary_cta_href' => '/contact',
            'hero_secondary_cta_label' => 'View selected work',
            'hero_secondary_cta_href' => '/work',
            'hero_image_path' => '/images/emmanuel-oti.png',
            'hero_image_alt' => 'Emmanuel Oti, founder of Kwesi Moore Digital',
            'hero_recent_work_note' => 'Recent work — Emergent Payments Africa, RestroHQ, EduGuard Portal',
            'work_heading' => 'Recent work',
            'work_description' => 'A studio that talks about craft should be able to show it.',
            'work_count' => 3,
            'trust_heading' => 'Evidence, not adjectives',
            'trust_description' => 'No invented stats — just what KMD actually does, every project.',
            'testimonials_heading' => 'What clients say',
            'faq_heading' => 'Questions people usually ask',
            'cta_heading' => 'Have something worth building?',
            'cta_copy' => "Tell us what you're building. We'll tell you honestly whether we're the right studio for it.",
            'cta_button_label' => 'Start a project',
            'cta_button_href' => '/contact',
        ]);
    }
}
