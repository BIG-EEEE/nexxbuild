<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The single row that answers "has this deployment been installed yet?" —
 * a dedicated table rather than a SiteSetting column, because that
 * question has to be answerable (and safe to fail) before we can assume
 * anything else about the schema exists (M14).
 */
#[Fillable(['installed_at', 'installed_by', 'app_version', 'activated_at', 'activated_by'])]
class InstallationState extends Model
{
    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function installedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'installed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function activatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    /**
     * "Activated" is a distinct, later step than "installed" — installed
     * only means the schema/admin account exist; activated means a Super
     * Admin has reviewed the readiness checklist and confirmed the
     * deployment is genuinely ready to go live. Never throws, for the
     * same reason isInstalled() doesn't.
     */
    public static function isActivated(): bool
    {
        try {
            return self::query()->whereNotNull('activated_at')->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Never throws — a missing table, an unreachable database, or a
     * completely fresh deploy must all read as "not installed" rather
     * than surface a raw exception to whoever just requested any page.
     *
     * The one exception is a *transient* connection failure — on shared
     * hosting MySQL can briefly refuse connections ("Too many
     * connections"), and that must not be mistaken for "not installed" and
     * bounce a visitor to /install. Those are retried a few times, and if
     * the database stays unreachable we fall back to a marker file written
     * the last time it answered "installed". Anything else (missing table,
     * bad credentials) is a real answer and returns false immediately.
     */
    public static function isInstalled(): bool
    {
        $marker = storage_path('app/.installed');
        $attempts = 4;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $installed = self::query()->whereNotNull('installed_at')->exists();

                if ($installed && ! app()->runningUnitTests() && ! is_file($marker)) {
                    @file_put_contents($marker, now()->toIso8601String());
                }

                return $installed;
            } catch (\Throwable $e) {
                if (! self::isTransientConnectionFailure($e)) {
                    return false;
                }

                Log::warning("InstallationState::isInstalled attempt {$attempt} failed: ".$e->getMessage());

                if ($attempt < $attempts) {
                    usleep(250_000 * $attempt);

                    try {
                        DB::purge();
                    } catch (\Throwable) {
                        // nothing to purge — the next attempt reconnects
                    }
                }
            }
        }

        return is_file($marker);
    }

    private static function isTransientConnectionFailure(\Throwable $e): bool
    {
        return Str::contains($e->getMessage(), [
            'Too many connections',
            'server has gone away',
            'Lost connection',
            'Connection refused',
            'Connection timed out',
            'Resource temporarily unavailable',
        ]);
    }

    public static function current(): ?self
    {
        try {
            return self::query()->first();
        } catch (\Throwable) {
            return null;
        }
    }
}
