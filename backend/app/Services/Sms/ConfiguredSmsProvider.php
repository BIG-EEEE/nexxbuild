<?php

namespace App\Services\Sms;

use App\Contracts\SmsProvider;
use App\Models\SmsSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * A generic HTTP-based SMS provider driven entirely by SmsSetting (M18
 * follow-up §4) -- the whole point of this class is that it never
 * hard-codes one vendor's request shape. An installation owner supplies
 * their gateway's endpoint, auth method, and field names; this class
 * only ever assembles the request from that configuration.
 *
 * Any 2xx HTTP response is treated as success -- a documented,
 * intentional limitation: some gateways return 200 with an error
 * encoded in the body, which a truly generic client can't reliably
 * parse without provider-specific logic (exactly what this class is
 * built to avoid). An admin's "Send test SMS" action is the practical
 * way to confirm a specific provider's real behavior.
 */
class ConfiguredSmsProvider implements SmsProvider
{
    public function send(string $to, string $message): SmsSendResult
    {
        $settings = SmsSetting::current();

        if (! $settings->isConfigured()) {
            return SmsSendResult::fail(null, 'SMS is not configured — an endpoint and API key are required.');
        }

        if (! $this->isSafeEndpoint((string) $settings->api_endpoint)) {
            Log::warning('SMS provider endpoint blocked as unsafe', ['endpoint' => $this->safeEndpoint($settings)]);

            return SmsSendResult::fail(null, 'The configured SMS endpoint resolves to a private or reserved address and was blocked.');
        }

        $params = $this->buildParams($settings, $to, $message);

        // A 'query' auth method puts the key directly in the request
        // params rather than a header -- merged in here (not inside
        // applyAuth()) since it has to land in the same params array
        // that becomes either the query string (GET) or form body
        // (POST), not a separate header.
        if ($settings->auth_method === 'query' && filled($settings->auth_query_param)) {
            $params[$settings->auth_query_param] = $settings->api_key;
        }

        try {
            $request = $this->applyAuth(Http::timeout(15), $settings);

            $response = strtoupper($settings->http_method) === 'GET'
                ? $request->get($settings->api_endpoint, $params)
                : $request->asForm()->post($settings->api_endpoint, $params);
        } catch (ConnectionException $e) {
            Log::warning('SMS provider unreachable', ['endpoint' => $this->safeEndpoint($settings)]);

            return SmsSendResult::networkError('Could not reach the SMS provider.');
        } catch (Throwable $e) {
            Log::warning('SMS provider request failed', ['endpoint' => $this->safeEndpoint($settings)]);

            return SmsSendResult::networkError('The SMS provider request failed unexpectedly.');
        }

        if (! $response->successful()) {
            Log::warning('SMS provider rejected the request', [
                'endpoint' => $this->safeEndpoint($settings),
                'status' => $response->status(),
            ]);

            return SmsSendResult::fail($response->status(), "The SMS provider returned HTTP {$response->status()}.");
        }

        return SmsSendResult::success($response->status());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildParams(SmsSetting $settings, string $to, string $message): array
    {
        $params = [
            $settings->to_param => $to,
            $settings->message_param => $message,
        ];

        if (filled($settings->sender_param) && filled($settings->sender_id)) {
            $params[$settings->sender_param] = $settings->sender_id;
        }

        foreach ((array) ($settings->extra_params ?? []) as $key => $value) {
            $params[$key] = is_string($value) ? $this->interpolate($value, $to, $message, $settings) : $value;
        }

        return $params;
    }

    private function interpolate(string $value, string $to, string $message, SmsSetting $settings): string
    {
        return str_replace(
            ['{{to}}', '{{message}}', '{{sender_id}}'],
            [$to, $message, (string) $settings->sender_id],
            $value,
        );
    }

    /**
     * Resolves the configured endpoint's host and rejects it if it points
     * at a private/loopback/link-local address — including 169.254.169.254,
     * the cloud metadata IP that link-local also covers. This is checked
     * fresh on every send (not just at save time), since a hostname could
     * be repointed via DNS after being saved. It is not immune to a
     * DNS-rebinding race between this check and the actual HTTP call a few
     * lines below — closing that fully would mean pinning the resolved IP
     * into the request itself, which Laravel's HTTP client has no simple
     * hook for. Only a compromised Super-Admin account (the sole role that
     * can configure this endpoint) benefits from that gap, so this is
     * deliberately scoped as defense in depth, not a hard guarantee.
     *
     * A hostname that fails to resolve is deliberately let through rather
     * than blocked — DNS lookups are unreliable in some hosting/sandbox
     * environments regardless of whether the target is legitimate, and a
     * host that genuinely doesn't resolve will just fail the real HTTP
     * call a few lines below with the existing ConnectionException
     * handling. The actual attack this guards against — an endpoint
     * pointed straight at a literal private/loopback/link-local IP, e.g.
     * 169.254.169.254 for a cloud metadata endpoint — never depends on DNS
     * resolution succeeding, so this stays effective against it.
     */
    private function isSafeEndpoint(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return false;
        }

        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return true;
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private function applyAuth(PendingRequest $request, SmsSetting $settings): PendingRequest
    {
        return match ($settings->auth_method) {
            'bearer' => $request->withToken((string) $settings->api_key),
            'header' => $request->withHeaders([(string) $settings->auth_header_name => (string) $settings->api_key]),
            'basic' => $request->withBasicAuth((string) $settings->api_key, (string) $settings->api_secret),
            // 'query' needs no header/token here -- the key is merged
            // directly into the request params before this is called.
            default => $request,
        };
    }

    /**
     * Never logs the endpoint's query string (a 'query' auth method
     * puts the API key there) or any request/response body -- only the
     * bare host+path, matching LicenseClient/UpdateClient's own logging
     * discipline of never letting a secret reach a log line.
     */
    private function safeEndpoint(SmsSetting $settings): string
    {
        $parts = parse_url((string) $settings->api_endpoint);

        return ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? 'unknown').($parts['path'] ?? '');
    }
}
