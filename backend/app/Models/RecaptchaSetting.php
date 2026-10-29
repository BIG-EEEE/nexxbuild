<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row settings table for reCAPTCHA configuration. `secret_key` is
 * the server-side verification key — encrypted at rest, `#[Hidden]`, never
 * exposed to the frontend. `site_key` is meant to be public (it's embedded
 * in the page's own JS to render the widget) so it's fine to send as-is.
 */
#[Fillable(['enabled', 'mode', 'site_key', 'secret_key', 'score_threshold'])]
#[Hidden(['secret_key'])]
class RecaptchaSetting extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'secret_key' => 'encrypted',
            'score_threshold' => 'float',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], ['enabled' => false, 'mode' => 'v3', 'score_threshold' => 0.5]);
    }

    public function isConfigured(): bool
    {
        return filled($this->site_key) && filled($this->secret_key);
    }
}
