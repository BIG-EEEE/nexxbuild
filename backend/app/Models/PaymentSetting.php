<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per payment provider (M11 follow-up: Paystack for Africa,
 * Stripe for everywhere else) — same self-creating convention as
 * SiteSetting/PricingSetting, just keyed by `provider` instead of being a
 * single global row. `enabled` means "this is the active provider at
 * checkout"; at most one row should ever have it true, enforced by
 * PaymentSettingController::update() rather than the schema.
 * `secret_key`/`webhook_secret` use Eloquent's `encrypted` cast (AES-256
 * via APP_KEY) so neither is ever stored in plain text, and both are
 * `#[Hidden]` so a stray `$paymentSetting` cast to an Inertia prop can
 * never leak them — the controller exposes only redacted
 * `hasSecretKey`/`hasWebhookSecret` booleans instead.
 */
#[Fillable(['provider', 'enabled', 'test_mode', 'public_key', 'secret_key', 'webhook_secret', 'currency'])]
#[Hidden(['secret_key', 'webhook_secret'])]
class PaymentSetting extends Model
{
    /**
     * @var array<string, array{label: string, region: string}>
     */
    public const PROVIDERS = [
        'paystack' => ['label' => 'Paystack', 'region' => 'Africa'],
        'stripe' => ['label' => 'Stripe', 'region' => 'Everywhere else'],
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'test_mode' => 'boolean',
            'secret_key' => 'encrypted',
            'webhook_secret' => 'encrypted',
        ];
    }

    public static function forProvider(string $provider): self
    {
        return self::query()->firstOrCreate(['provider' => $provider], [
            'enabled' => false,
            'test_mode' => true,
            'currency' => $provider === 'paystack' ? 'GHS' : 'USD',
        ]);
    }

    /**
     * The provider actually used at checkout right now — null when
     * nothing has been enabled yet, which callers must treat as
     * "payments unavailable" rather than falling back to a default.
     */
    public static function active(): ?self
    {
        return self::query()->where('enabled', true)->first();
    }

    public function isConfigured(): bool
    {
        return filled($this->secret_key);
    }
}
