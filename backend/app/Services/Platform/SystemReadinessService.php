<?php

namespace App\Services\Platform;

use App\Models\EmailSetting;
use App\Models\InstallationState;
use App\Models\LicenseState;
use App\Models\PaymentSetting;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Status\HealthCheckService;

/**
 * "Is this deployment actually ready to run for real" — distinct from the
 * installer's checkRequirements() (server capability, checked once during
 * install) and from HealthCheckService (is it up *right now*). This reuses
 * both rather than re-deriving the same signals, and adds the
 * configuration-completeness checks that only make sense post-install:
 * has a Super Admin, has outgoing email, has payments, has branding.
 */
class SystemReadinessService
{
    public function __construct(private readonly HealthCheckService $health) {}

    /**
     * @return array<int, array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}>
     */
    public function checklist(): array
    {
        return [
            $this->installed(),
            $this->superAdminExists(),
            $this->debugDisabled(),
            $this->httpsInProduction(),
            $this->emailConfigured(),
            $this->paymentsConfigured(),
            $this->brandingSet(),
            $this->schedulerRunning(),
            $this->licenseActivated(),
        ];
    }

    public function isReady(): bool
    {
        return collect($this->checklist())->doesntContain(fn (array $check) => $check['status'] === 'fail');
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function installed(): array
    {
        $installed = InstallationState::isInstalled();

        return [
            'key' => 'installed',
            'label' => 'Application installed',
            'status' => $installed ? 'pass' : 'fail',
            'message' => $installed
                ? 'The installer has completed successfully.'
                : 'The installer has not been run yet.',
        ];
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function superAdminExists(): array
    {
        $exists = User::query()
            ->whereNull('client_id')
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->exists();

        return [
            'key' => 'super_admin',
            'label' => 'Active Super Admin account',
            'status' => $exists ? 'pass' : 'fail',
            'message' => $exists
                ? 'At least one active Super Admin can sign in.'
                : 'No active Super Admin account exists — no one can manage the platform.',
        ];
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function debugDisabled(): array
    {
        $debug = (bool) config('app.debug');
        $isProduction = config('app.env') === 'production';
        $ok = ! $debug || ! $isProduction;

        return [
            'key' => 'debug_mode',
            'label' => 'Debug mode',
            'status' => $ok ? 'pass' : 'fail',
            'message' => $ok
                ? 'APP_DEBUG is off in production (or this is not a production environment).'
                : 'APP_DEBUG is on in production — stack traces are visible to visitors.',
        ];
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function httpsInProduction(): array
    {
        $isProduction = config('app.env') === 'production';
        $isHttps = str_starts_with((string) config('app.url'), 'https://');
        $ok = ! $isProduction || $isHttps;

        return [
            'key' => 'https',
            'label' => 'HTTPS',
            'status' => $ok ? 'pass' : 'warning',
            'message' => $ok
                ? 'The app URL uses HTTPS (or this is not a production environment).'
                : 'APP_URL is not using HTTPS in production.',
        ];
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function emailConfigured(): array
    {
        $settings = EmailSetting::current();
        $ok = $settings->isConfigured() && $settings->enabled;

        return [
            'key' => 'email',
            'label' => 'Outgoing email',
            'status' => $ok ? 'pass' : 'warning',
            'message' => $ok
                ? 'Outgoing email is configured and enabled.'
                : 'Outgoing email is not fully configured — invitations and notifications will not be delivered.',
        ];
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function paymentsConfigured(): array
    {
        $active = PaymentSetting::active();
        $ok = $active !== null && $active->isConfigured();

        return [
            'key' => 'payments',
            'label' => 'Payment provider',
            'status' => $ok ? 'pass' : 'warning',
            'message' => $ok
                ? "{$active->provider} is configured and active at checkout."
                : 'No payment provider is configured and enabled — commerce checkout will fail.',
        ];
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function brandingSet(): array
    {
        $settings = SiteSetting::current();
        $ok = filled($settings->brand_name) && filled($settings->contact_email);

        return [
            'key' => 'branding',
            'label' => 'Site branding',
            'status' => $ok ? 'pass' : 'warning',
            'message' => $ok
                ? 'Brand name and contact email are set.'
                : 'Brand name or contact email is missing from Settings.',
        ];
    }

    /**
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function schedulerRunning(): array
    {
        $result = $this->health->scheduler();

        return [
            'key' => 'scheduler',
            'label' => 'Scheduler',
            'status' => $result['status'] === 'operational' ? 'pass' : 'warning',
            'message' => $result['note'] ?? 'The scheduler has run recently.',
        ];
    }

    /**
     * Reflects real state from KMD-Platform (M15), not just "a key string
     * is present" — a network outage never demotes this to `fail`, since
     * a previously-valid, currently-unreachable license is still a
     * license, just one this check can't currently reconfirm.
     *
     * @return array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}
     */
    private function licenseActivated(): array
    {
        $state = LicenseState::current();

        if (! $state->isActivated()) {
            return [
                'key' => 'license',
                'label' => 'License activated',
                'status' => 'warning',
                'message' => 'No license has been activated for this installation.',
            ];
        }

        if ($state->isCurrentlyValid()) {
            return [
                'key' => 'license',
                'label' => 'License activated',
                'status' => 'pass',
                'message' => "License is {$state->status} — last confirmed with KMD-Platform ".
                    ($state->last_validated_at?->diffForHumans() ?? 'recently').'.',
            ];
        }

        if ($state->last_check_outcome === 'unreachable') {
            return [
                'key' => 'license',
                'label' => 'License activated',
                'status' => 'warning',
                'message' => 'A license is activated, but the licensing server could not be reached on the last check.',
            ];
        }

        return [
            'key' => 'license',
            'label' => 'License activated',
            'status' => 'warning',
            'message' => $state->last_error_message ?? 'This license is not currently valid.',
        ];
    }
}
