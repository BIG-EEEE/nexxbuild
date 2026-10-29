<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row settings table (same convention as SiteSetting/PaymentSetting)
 * for "Sign in with Google" configuration. `client_secret` uses Eloquent's
 * `encrypted` cast and is `#[Hidden]` — GoogleAuthSettingController exposes
 * only a redacted `hasClientSecret` boolean, never the raw value.
 */
#[Fillable(['enabled', 'client_id', 'client_secret'])]
#[Hidden(['client_secret'])]
class GoogleAuthSetting extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'client_secret' => 'encrypted',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], ['enabled' => false]);
    }

    public function isConfigured(): bool
    {
        return filled($this->client_id) && filled($this->client_secret);
    }
}
