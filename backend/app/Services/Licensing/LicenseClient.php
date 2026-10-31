<?php

namespace App\Services\Licensing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A thin wrapper around KMD-Platform's real licensing API — same posture
 * as PaystackGateway/StripeGateway (M11): server-side only, `Http::`
 * facade, a strict timeout, and a `ConnectionException` caught into a
 * distinct "unreachable" outcome rather than a thrown exception. This is
 * the *only* place in KMD Agency that talks to KMD-Platform over HTTP.
 *
 * The three endpoints below (`/licenses/activate`, `/licenses/validate`,
 * `/licenses/deactivate`) are KMD-Platform's real, already-built API —
 * found via direct inspection of that codebase's `routes/api.php` and
 * `app/Http/Controllers/Api/V1/Licensing/*`, not invented. They require no
 * API key: KMD-Platform's own design documents "possession of the license
 * key" as the credential for these three routes specifically (its
 * `ResolvesLicenseRequest` trait + rate limiting is the whole protection
 * model) — an API key is only required for its `licenses.index` staff/
 * partner endpoint, which KMD Agency has no reason to call.
 */
class LicenseClient
{
    public function activate(string $licenseKey, string $domain, string $siteUrl, ?string $siteName = null): LicenseApiResult
    {
        return $this->call('/licenses/activate', [
            'license_key' => $licenseKey,
            'product' => $this->product(),
            'domain' => $domain,
            'site_url' => $siteUrl,
            'php_version' => PHP_VERSION,
            'plugin_version' => config('app.version', '1.0.0'),
            'site_name' => $siteName,
        ], expectedStatus: 201);
    }

    public function validate(string $licenseKey, string $domain): LicenseApiResult
    {
        return $this->call('/licenses/validate', [
            'license_key' => $licenseKey,
            'product' => $this->product(),
            'domain' => $domain,
            'plugin_version' => config('app.version', '1.0.0'),
        ]);
    }

    public function deactivate(string $licenseKey, string $domain): LicenseApiResult
    {
        return $this->call('/licenses/deactivate', [
            'license_key' => $licenseKey,
            'product' => $this->product(),
            'domain' => $domain,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function call(string $path, array $payload, int $expectedStatus = 200): LicenseApiResult
    {
        if ($this->baseUrl() === '') {
            return LicenseApiResult::fail('not_configured', 'The licensing platform URL is not configured.');
        }

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->timeout((int) config('licensing.timeout', 10))
                ->acceptJson()
                ->post($path, $payload);
        } catch (ConnectionException $e) {
            Log::warning('Licensing API unreachable', ['path' => $path, 'message' => $e->getMessage()]);

            return LicenseApiResult::networkError('Could not reach the licensing server.');
        } catch (Throwable $e) {
            // Anything else (DNS, SSL, malformed response) is still "we
            // couldn't complete this check" — never surfaced as "your
            // license is invalid," which would be a false, damaging claim.
            Log::warning('Licensing API request failed', ['path' => $path, 'message' => $e->getMessage()]);

            return LicenseApiResult::networkError('The licensing server request failed unexpectedly.');
        }

        $body = $response->json();

        if (! is_array($body) || ! array_key_exists('success', $body)) {
            Log::warning('Licensing API returned an unexpected response', ['path' => $path, 'status' => $response->status()]);

            return LicenseApiResult::networkError('The licensing server returned an unexpected response.');
        }

        if ($body['success'] !== true || $response->status() !== $expectedStatus) {
            $error = $body['error'] ?? [];

            return LicenseApiResult::fail(
                (string) ($error['code'] ?? 'unknown_error'),
                (string) ($error['message'] ?? 'The licensing server rejected this request.'),
            );
        }

        $data = $body['data'] ?? [];

        return new LicenseApiResult(
            valid: (bool) ($data['valid'] ?? true),
            code: $data['code'] ?? null,
            message: $data['message'] ?? null,
            type: $data['type'] ?? null,
            status: $data['status'] ?? null,
            domain: $data['domain'] ?? null,
            expiresAt: $data['expires_at'] ?? null,
            supportExpiresAt: $data['support_expires_at'] ?? null,
            supportExpired: (bool) ($data['support_expired'] ?? false),
            activationsUsed: $data['activations_used'] ?? null,
            activationsLimit: $data['activations_limit'] ?? null,
        );
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('licensing.platform_url'), '/');
    }

    private function product(): string
    {
        return (string) config('licensing.product_slug');
    }
}
