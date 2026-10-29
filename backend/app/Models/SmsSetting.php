<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row settings table for a generic, configurable SMS provider
 * (M18 follow-up §4) -- same self-creating-singleton, encrypted-secret,
 * never-exposed-to-frontend convention as RecaptchaSetting/EmailSetting/
 * PaymentSetting. Deliberately provider-agnostic: an installation owner
 * points this at whatever HTTP-based SMS gateway they already have an
 * account with (Twilio, Africa's Talking, Termii, etc.) via
 * ConfiguredSmsProvider, rather than the app hard-coding one vendor's SDK.
 */
#[Fillable([
    'enabled', 'provider_name', 'api_endpoint', 'http_method', 'auth_method',
    'auth_header_name', 'auth_query_param', 'api_key', 'api_secret',
    'sender_id', 'to_param', 'message_param', 'sender_param', 'extra_params',
])]
#[Hidden(['api_key', 'api_secret'])]
class SmsSetting extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'api_key' => 'encrypted',
            'api_secret' => 'encrypted',
            'extra_params' => 'array',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'enabled' => false,
            'http_method' => 'POST',
            'auth_method' => 'bearer',
            'to_param' => 'to',
            'message_param' => 'message',
        ]);
    }

    public function isConfigured(): bool
    {
        return filled($this->api_endpoint) && filled($this->api_key);
    }
}
