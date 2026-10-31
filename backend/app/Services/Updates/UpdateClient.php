<?php

namespace App\Services\Updates;

use App\Services\Licensing\LicenseClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A thin wrapper around KMD-Platform's real WordPress-Update-Delivery API
 * (M5 on that side) -- same posture as {@see LicenseClient}:
 * server-side only, `Http::` facade, a strict timeout, `ConnectionException`
 * caught into a distinct "unreachable" outcome, never thrown. The routes
 * below (`/update/check`, `/update/checksum`) are KMD-Platform's real,
 * already-built API -- found via direct inspection of that codebase's
 * `routes/api.php`, `UpdateCheckController`/`ChecksumController`, and
 * `ManifestBuilder`/`UpdateService`, not invented.
 *
 * Unlike the licensing endpoints (POST, credentials in the body), these
 * are GET requests with `license_key` in the query string -- an existing
 * characteristic of KMD-Platform's own already-built contract, not
 * something introduced here. Error logging below only ever includes the
 * path, never the full query string, so the license key never reaches a
 * log line from this side.
 */
class UpdateClient
{
    public function check(string $licenseKey, string $domain, ?string $currentVersion): UpdateApiResult
    {
        return $this->call('/update/check', [
            'license_key' => $licenseKey,
            'product' => $this->product(),
            'domain' => $domain,
            'channel' => $this->channel(),
            'version' => $currentVersion,
        ], function (array $data): UpdateApiResult {
            return new UpdateApiResult(
                ok: true,
                newVersion: $data['new_version'] ?? null,
                updateAvailable: (bool) ($data['update_available'] ?? false),
                downloadUrl: $data['package'] ?? null,
                minPhpVersion: $data['requires_php'] ?? null,
                changelog: $data['upgrade_notice'] ?? null,
                lastUpdated: $data['last_updated'] ?? null,
            );
        });
    }

    public function checksum(string $licenseKey, ?string $version = null): UpdateApiResult
    {
        return $this->call('/update/checksum', [
            'license_key' => $licenseKey,
            'product' => $this->product(),
            'channel' => $this->channel(),
            'version' => $version,
        ], function (array $data): UpdateApiResult {
            return new UpdateApiResult(
                ok: true,
                newVersion: $data['version'] ?? null,
                checksumSha256: $data['checksum_sha256'] ?? null,
                filesizeBytes: $data['filesize_bytes'] ?? null,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  callable(array<string, mixed>): UpdateApiResult  $onSuccess
     */
    private function call(string $path, array $query, callable $onSuccess): UpdateApiResult
    {
        if ($this->baseUrl() === '') {
            return UpdateApiResult::fail('not_configured', 'The licensing platform URL is not configured.');
        }

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->timeout((int) config('licensing.timeout', 10))
                ->acceptJson()
                ->get($path, array_filter($query, fn ($value) => $value !== null));
        } catch (ConnectionException $e) {
            Log::warning('Update API unreachable', ['path' => $path]);

            return UpdateApiResult::networkError('Could not reach the update server.');
        } catch (Throwable $e) {
            Log::warning('Update API request failed', ['path' => $path]);

            return UpdateApiResult::networkError('The update server request failed unexpectedly.');
        }

        $body = $response->json();

        if (! is_array($body) || ! array_key_exists('success', $body)) {
            Log::warning('Update API returned an unexpected response', ['path' => $path, 'status' => $response->status()]);

            return UpdateApiResult::networkError('The update server returned an unexpected response.');
        }

        if ($body['success'] !== true) {
            $error = $body['error'] ?? [];

            return UpdateApiResult::fail(
                (string) ($error['code'] ?? 'unknown_error'),
                (string) ($error['message'] ?? 'The update server rejected this request.'),
            );
        }

        return $onSuccess($body['data'] ?? []);
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('licensing.platform_url'), '/');
    }

    private function product(): string
    {
        return (string) config('licensing.product_slug');
    }

    private function channel(): string
    {
        return (string) config('updates.channel', 'stable');
    }
}
