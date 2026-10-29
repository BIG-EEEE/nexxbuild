<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * The single outgoing-mail configuration row (M12 §6) — same
 * self-creating singleton convention as SiteSetting/PricingSetting/the
 * pre-multi-provider PaymentSetting. `password` is `#[Hidden]` and
 * encrypted at rest so a stray `$emailSetting` cast to an Inertia prop
 * can never leak it — the controller exposes only a redacted
 * `hasPassword` boolean instead.
 */
#[Fillable([
    'driver', 'host', 'port', 'username', 'password', 'encryption',
    'from_address', 'from_name', 'reply_to', 'enabled',
])]
#[Hidden(['password'])]
class EmailSetting extends Model
{
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'enabled' => 'boolean',
            'password' => 'encrypted',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'driver' => 'smtp',
            'enabled' => false,
        ]);
    }

    public function isConfigured(): bool
    {
        // sendmail needs no SMTP host, only a From address.
        return filled($this->from_address) && ($this->driver === 'sendmail' || filled($this->host));
    }

    /**
     * Symfony Mailer's SMTP transport only recognizes the DSN schemes
     * "smtp" (plain or STARTTLS, negotiated automatically — this is what
     * `encryption: tls` / port 587 actually means) and "smtps" (implicit
     * TLS from the first byte — what `encryption: ssl` / port 465 means).
     * "tls" and "ssl" are never valid scheme values on their own; passing
     * $this->encryption straight through as the scheme threw "The 'tls'
     * scheme is not supported" on every send, regardless of which option
     * was chosen in the settings UI.
     */
    public function transportScheme(): string
    {
        return $this->encryption === 'ssl' ? 'smtps' : 'smtp';
    }
}
