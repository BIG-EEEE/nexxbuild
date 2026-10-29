<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Structurally controlled email content (M12 §7) — subject/intro/button
 * label/footer only, no arbitrary HTML/Blade/PHP from the admin UI. Each
 * `key` may only use the tokens listed for it in TOKENS; anything else
 * typed as `{{...}}` is rendered as literal text by TemplateRenderer,
 * never evaluated.
 */
#[Fillable(['key', 'subject', 'intro', 'button_label', 'footer', 'is_active'])]
class EmailTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @var array<string, list<string>>
     */
    public const TOKENS = [
        'order_confirmation' => ['customer_name', 'order_number', 'order_total', 'site_name'],
    ];

    public static function forKey(string $key): ?self
    {
        return self::query()->where('key', $key)->where('is_active', true)->first();
    }
}
