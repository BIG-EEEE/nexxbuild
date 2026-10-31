<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The single row that answers "what does KMD-Platform (the real licensing
 * authority) last tell us about this installation's license?" (M15) — the
 * same self-creating-singleton convention as InstallationState/EmailSetting/
 * PaymentSetting. Every field here is either a value the Super Admin typed
 * in, or a value that arrived in a real API response from KMD-Platform;
 * nothing is ever fabricated locally.
 */
#[Fillable([
    'installation_id', 'license_key', 'domain',
    'status', 'type', 'activations_used', 'activations_limit',
    'expires_at', 'support_expires_at', 'support_expired',
    'activated_at', 'last_validated_at', 'last_checked_at',
    'last_check_outcome', 'last_error_code', 'last_error_message',
])]
class LicenseState extends Model
{
    protected function casts(): array
    {
        return [
            'activations_used' => 'integer',
            'activations_limit' => 'integer',
            'expires_at' => 'datetime',
            'support_expires_at' => 'datetime',
            'support_expired' => 'boolean',
            'activated_at' => 'datetime',
            'last_validated_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    /**
     * The `installation_id` is generated exactly once, the first time
     * anything touches this row — stable identity for the lifetime of the
     * deployment, never regenerated on activate/deactivate/re-activate.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'installation_id' => (string) Str::uuid(),
        ]);
    }

    public function isActivated(): bool
    {
        return filled($this->license_key) && $this->activated_at !== null;
    }

    /**
     * The last check reached KMD-Platform and it said the license is
     * currently good — the only condition that should read as "licensed"
     * anywhere in the UI.
     */
    public function isCurrentlyValid(): bool
    {
        return $this->isActivated() && $this->last_check_outcome === 'valid';
    }
}
