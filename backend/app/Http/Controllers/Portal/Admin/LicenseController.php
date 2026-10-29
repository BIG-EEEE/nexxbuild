<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivateLicenseRequest;
use App\Http\Requests\Admin\UpdatePlatformOperationsRequest;
use App\Models\PlatformOperationsSetting;
use App\Services\Licensing\LicenseService;
use App\Services\Updates\UpdateService;
use App\Support\Demo\DemoMode;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Super-Admin-facing side of KMD Agency's integration with
 * KMD-Platform, the real licensing authority (M15). Every mutating action
 * here goes through {@see LicenseService} — nothing in this controller
 * talks to KMD-Platform directly, and no licensing secret (there isn't
 * one; the license key itself is the credential) ever reaches an Inertia
 * prop beyond what the Super Admin already typed in.
 */
class LicenseController extends Controller
{
    public function __construct(private readonly LicenseService $licenses) {}

    public function edit(UpdateService $updates): Response
    {
        $state = $this->licenses->state();
        $demo = DemoMode::enabled();

        return Inertia::render('Portal/Admin/Platform/License', [
            ...UpdateController::pageProps($updates),
            'license' => [
                'is_activated' => $state->isActivated(),
                // Always masked, not just in demo mode — same write-only
                // posture as every other credential in this app
                // (PaymentSetting, EmailSetting). Nothing in the frontend
                // actually reads this value for display; it existed only
                // as an unredacted leftover.
                'license_key' => $this->mask($state->license_key),
                'domain' => $demo ? $this->mask($state->domain) : $state->domain,
                'status' => $state->status,
                'type' => $state->type,
                'activations_used' => $state->activations_used,
                'activations_limit' => $state->activations_limit,
                'expires_at' => $state->expires_at,
                'support_expires_at' => $state->support_expires_at,
                'support_expired' => $state->support_expired,
                'activated_at' => $state->activated_at,
                'last_validated_at' => $state->last_validated_at,
                'last_checked_at' => $state->last_checked_at,
                'last_check_outcome' => $state->last_check_outcome,
                'last_error_message' => $demo ? null : $state->last_error_message,
            ],
            'installationId' => $demo ? null : $this->licenses->installationIdentity(),
            'platformConfigured' => filled(config('licensing.platform_url')),
            'productSlug' => (string) config('licensing.product_slug'),
            'demoMode' => $demo,
            'operations' => $this->operationsProps(),
        ]);
    }

    /**
     * @return array{updateCheckIntervalHours: int, licenseValidationIntervalHours: int, mediaMaxUploadKb: int, updateCheckIntervalOverridden: bool, licenseValidationIntervalOverridden: bool, mediaMaxUploadKbOverridden: bool}
     */
    private function operationsProps(): array
    {
        $settings = PlatformOperationsSetting::current();

        return [
            // Always the value actually in effect right now (the DB
            // override if set, otherwise config's own env-backed
            // default) -- the form shows what's real, never a blank
            // field next to a value silently coming from elsewhere.
            'updateCheckIntervalHours' => $settings->update_check_interval_hours ?? (int) config('updates.check_interval_hours'),
            'licenseValidationIntervalHours' => $settings->license_validation_interval_hours ?? (int) config('licensing.validation_interval_hours'),
            'mediaMaxUploadKb' => $settings->media_max_upload_kb ?? (int) config('media.max_upload_kb'),
            'updateCheckIntervalOverridden' => $settings->update_check_interval_hours !== null,
            'licenseValidationIntervalOverridden' => $settings->license_validation_interval_hours !== null,
            'mediaMaxUploadKbOverridden' => $settings->media_max_upload_kb !== null,
        ];
    }

    public function updateOperations(UpdatePlatformOperationsRequest $request): RedirectResponse
    {
        PlatformOperationsSetting::current()->update($request->validated());

        return back()->with('success', 'Scheduler and upload settings updated.');
    }

    /**
     * Reduces a real value to its shape only — `KMD-NBXF-A9AG-XEJ2-RHKF`
     * becomes `KMD-••••-••••-••••-••••`, `app.kwesimooredigital.com`
     * becomes `•••.••••••••••••••••.•••` — enough to show a real license
     * *is* attached without a demo visitor ever reading a value they
     * could copy and try to reuse.
     */
    private function mask(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return preg_replace_callback('/[A-Za-z0-9]/', fn () => '•', $value);
    }

    public function activate(ActivateLicenseRequest $request): RedirectResponse
    {
        $result = $this->licenses->activate($request->validated('license_key'));

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function refresh(): RedirectResponse
    {
        $result = $this->licenses->refresh();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function destroy(): RedirectResponse
    {
        $result = $this->licenses->deactivate();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
