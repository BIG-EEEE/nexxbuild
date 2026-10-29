<?php

namespace App\Services\Installation;

use App\Http\Controllers\Install\InstallController;
use App\Models\LicenseState;
use App\Models\SiteSetting;
use App\Services\Licensing\LicenseClient;
use App\Services\Licensing\LicenseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Verifies a license against KMD-Platform before the application database
 * exists at all (M18 §B) — the installer's own database migrations haven't
 * run yet at this point, so nothing here can use {@see LicenseState}
 * or {@see SiteSetting} (both Eloquent models backed by tables
 * that don't exist yet). This calls {@see LicenseClient} directly instead
 * of going through the DB-coupled {@see LicenseService::activate()}.
 *
 * The result of a successful check is held only in the PHP session (the
 * file session driver is already usable pre-DB — the requirements step
 * writes to storage before any DB exists too) — never in `.env` (long-lived
 * on disk, unlike this short-lived, single-purpose token) and never in a
 * database row (none exists yet). The license key itself is additionally
 * encrypted before being placed in session, defense-in-depth on top of
 * Laravel's own session protections.
 *
 * Once the database exists, {@see InstallController::storeDatabase()}
 * replays real activation via {@see LicenseService::activate()} — this
 * class's job ends the moment that succeeds.
 */
class PreDbLicenseVerifier
{
    private const SESSION_KEY = 'install.license_key';

    private const SESSION_VERIFIED_AT = 'install.license_verified_at';

    private const TTL_MINUTES = 30;

    public function __construct(
        private readonly LicenseClient $client,
        private readonly LicenseService $licenseService,
    ) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function verify(Request $request, string $licenseKey): array
    {
        $licenseKey = trim($licenseKey);

        // LicenseService::domain() only reads config('app.url') — it never
        // touches LicenseState or any other DB-backed model, so it's safe
        // to reuse here even though the rest of that service isn't.
        $domain = $this->licenseService->domain();
        $siteUrl = (string) config('app.url');

        // siteName is deliberately omitted (SiteSetting requires a DB
        // table that doesn't exist yet) — it's an optional, purely
        // cosmetic field on KMD-Platform's side, never required to
        // activate.
        $result = $this->client->activate($licenseKey, $domain, $siteUrl, siteName: null);

        if ($result->networkError) {
            return ['ok' => false, 'message' => 'Could not reach the licensing server. Please try again shortly.'];
        }

        if (! $result->valid) {
            return ['ok' => false, 'message' => $result->message ?? 'This license could not be activated.'];
        }

        $request->session()->put(self::SESSION_KEY, Crypt::encryptString($licenseKey));
        $request->session()->put(self::SESSION_VERIFIED_AT, now()->toIso8601String());

        return ['ok' => true, 'message' => 'License verified.'];
    }

    public function isVerified(Request $request): bool
    {
        return $this->licenseKey($request) !== null;
    }

    /**
     * Decrypts and returns the verified license key, or null if nothing
     * was verified, verification expired, or the session value is
     * corrupt/tampered. Never throws.
     */
    public function licenseKey(Request $request): ?string
    {
        $verifiedAt = $request->session()->get(self::SESSION_VERIFIED_AT);

        if (! is_string($verifiedAt)) {
            return null;
        }

        try {
            $parsed = Carbon::parse($verifiedAt);
        } catch (Throwable) {
            return null;
        }

        if ($parsed->diffInMinutes(now()) > self::TTL_MINUTES) {
            return null;
        }

        $encrypted = $request->session()->get(self::SESSION_KEY);

        if (! is_string($encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    public function clear(Request $request): void
    {
        $request->session()->forget([self::SESSION_KEY, self::SESSION_VERIFIED_AT]);
    }
}
