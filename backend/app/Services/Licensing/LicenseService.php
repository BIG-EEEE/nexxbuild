<?php

namespace App\Services\Licensing;

use App\Models\LicenseState;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The orchestration layer between KMD Agency's admin UI and
 * {@see LicenseClient} — the single place that decides what a KMD-Platform
 * response means for {@see LicenseState}. Never scattered across
 * controllers (M15 §Phase 3): LicenseController only ever calls this.
 *
 * A `LicenseStatus::` code KMD-Platform's validator returns for an
 * unusable license (e.g. `license_expired`) is literally
 * `'license_'.$status->value` on their side (verified by reading
 * `LicenseValidator::check()`) — decoding that prefix back into a cached
 * status here is reading their own documented shape, not guessing at one.
 */
class LicenseService
{
    private const LICENSE_STATUS_CODE_PREFIX = 'license_';

    public function __construct(private readonly LicenseClient $client) {}

    public function state(): LicenseState
    {
        return LicenseState::current();
    }

    public function installationIdentity(): string
    {
        return $this->state()->installation_id;
    }

    /**
     * The bare host KMD Agency activates under — the same normalization
     * KMD-Platform's own `LicenseActivation::normalizeDomain()` applies,
     * so what's displayed here always matches what's stored there.
     */
    public function domain(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: (string) config('app.url');

        return Str::of($host)->lower()->trim()->replaceStart('www.', '')->value();
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function activate(string $licenseKey): array
    {
        $licenseKey = trim($licenseKey);
        $domain = $this->domain();
        $siteUrl = (string) config('app.url');
        $siteName = SiteSetting::current()->brand_name;

        $result = $this->client->activate($licenseKey, $domain, $siteUrl, $siteName);

        if ($result->networkError) {
            return ['ok' => false, 'message' => 'Could not reach the licensing server. Please try again shortly.'];
        }

        if (! $result->valid) {
            return ['ok' => false, 'message' => $result->message ?? 'This license could not be activated.'];
        }

        $this->state()->update([
            'license_key' => $licenseKey,
            'domain' => $domain,
            'activated_at' => now(),
        ]);

        // /activate's own response carries no type/status/expiry — only
        // /validate does (see the audit) — so activation immediately
        // follows up with a real validation call to hydrate that state,
        // rather than leaving it blank until the next scheduled check.
        $this->refresh();

        Log::info('License activated', ['installation_id' => $this->installationIdentity(), 'domain' => $domain]);

        return ['ok' => true, 'message' => 'License activated.'];
    }

    /**
     * Re-validates the currently activated license. Safe to call from the
     * admin "Refresh license" button or the scheduled `license:validate`
     * command — idempotent, and a network failure here never destroys
     * the last known-good cached state (M15 §Phase 9).
     *
     * @return array{ok: bool, unreachable: bool, message: string}
     */
    public function refresh(): array
    {
        $state = $this->state();

        if (! $state->isActivated()) {
            return ['ok' => false, 'unreachable' => false, 'message' => 'No license is currently activated.'];
        }

        $result = $this->client->validate((string) $state->license_key, (string) $state->domain);

        if ($result->networkError) {
            $state->update([
                'last_checked_at' => now(),
                'last_check_outcome' => 'unreachable',
                'last_error_code' => $result->code,
                'last_error_message' => $result->message,
            ]);

            return ['ok' => false, 'unreachable' => true, 'message' => $result->message ?? 'Could not reach the licensing server.'];
        }

        if ($result->valid) {
            $state->update([
                'status' => $result->status,
                'type' => $result->type,
                'expires_at' => $result->expiresAt,
                'support_expires_at' => $result->supportExpiresAt,
                'support_expired' => $result->supportExpired,
                'activations_used' => $result->activationsUsed,
                'activations_limit' => $result->activationsLimit,
                'last_validated_at' => now(),
                'last_checked_at' => now(),
                'last_check_outcome' => 'valid',
                'last_error_code' => null,
                'last_error_message' => null,
            ]);

            return ['ok' => true, 'unreachable' => false, 'message' => 'License is valid.'];
        }

        // A real "no" from KMD-Platform — reached the server, and it says
        // this license/domain combination isn't currently good. Only
        // overwrite the cached `status` when the code actually decodes to
        // one (e.g. `license_expired`) — a domain/product-level rejection
        // carries no status of its own, so the last known one is left as
        // the most honest thing still on record.
        $derivedStatus = $this->deriveStatusFromCode($result->code);

        $state->update([
            ...($derivedStatus !== null ? ['status' => $derivedStatus] : []),
            'last_validated_at' => now(),
            'last_checked_at' => now(),
            'last_check_outcome' => 'invalid',
            'last_error_code' => $result->code,
            'last_error_message' => $result->message,
        ]);

        return ['ok' => false, 'unreachable' => false, 'message' => $result->message ?? 'This license is no longer valid.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function deactivate(): array
    {
        $state = $this->state();

        if (! $state->isActivated()) {
            return ['ok' => false, 'message' => 'No license is currently activated.'];
        }

        $result = $this->client->deactivate((string) $state->license_key, (string) $state->domain);

        if ($result->networkError) {
            return ['ok' => false, 'message' => 'Could not reach the licensing server. Please try again shortly.'];
        }

        if (! $result->valid) {
            return ['ok' => false, 'message' => $result->message ?? 'This license could not be removed.'];
        }

        $state->update([
            'license_key' => null,
            'domain' => null,
            'status' => null,
            'type' => null,
            'activations_used' => null,
            'activations_limit' => null,
            'expires_at' => null,
            'support_expires_at' => null,
            'support_expired' => false,
            'activated_at' => null,
            'last_validated_at' => null,
            'last_checked_at' => now(),
            'last_check_outcome' => null,
            'last_error_code' => null,
            'last_error_message' => null,
        ]);

        Log::info('License deactivated', ['installation_id' => $this->installationIdentity()]);

        return ['ok' => true, 'message' => 'License removed from this installation.'];
    }

    private function deriveStatusFromCode(?string $code): ?string
    {
        if ($code === null || ! str_starts_with($code, self::LICENSE_STATUS_CODE_PREFIX)) {
            return null;
        }

        return substr($code, strlen(self::LICENSE_STATUS_CODE_PREFIX));
    }
}
