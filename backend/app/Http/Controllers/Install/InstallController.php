<?php

namespace App\Http\Controllers\Install;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureLicenseIsActive;
use App\Models\InstallationState;
use App\Models\LicenseState;
use App\Models\SiteSetting;
use App\Services\Installation\InstallationService;
use App\Services\Installation\PreDbLicenseVerifier;
use App\Services\Licensing\LicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M14 first-run installer. Every step is also reachable directly by
 * URL — EnsureApplicationIsInstalled is what actually prevents re-running
 * this after installed_at is set, not the absence of a link.
 */
class InstallController extends Controller
{
    public function __construct(
        private readonly InstallationService $installer,
        private readonly LicenseService $licenses,
        private readonly PreDbLicenseVerifier $preDbLicense,
    ) {}

    /**
     * The revenue-critical step (M17.1, moved to first in M18 §B): nothing
     * past this point is reachable without a license KMD-Platform itself
     * has confirmed as real — including the database configuration step,
     * closing the gap where a purchaser could otherwise set up the
     * database first and attempt to manipulate local license state
     * directly before ever proving they hold a real license. The database
     * doesn't exist yet at this point, so this can't use LicenseState —
     * see {@see PreDbLicenseVerifier}. The ongoing gate —
     * {@see EnsureLicenseIsActive} — is what keeps enforcing this after
     * install completes; this step only covers the one-time setup moment.
     */
    public function showLicense(Request $request): Response
    {
        return Inertia::render('Install/License', [
            'platformConfigured' => filled(config('licensing.platform_url')),
            'alreadyVerified' => $this->preDbLicense->isVerified($request),
        ]);
    }

    public function storeLicense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->preDbLicense->verify($request, $validated['license_key']);

        if (! $result['ok']) {
            return back()->withErrors(['license_key' => $result['message']])->withInput();
        }

        return to_route('install.welcome');
    }

    public function welcome(Request $request): Response
    {
        if (! $this->preDbLicense->isVerified($request)) {
            return Inertia::render('Install/License', [
                'platformConfigured' => filled(config('licensing.platform_url')),
                'alreadyVerified' => false,
            ]);
        }

        return Inertia::render('Install/Welcome', [
            'appVersion' => config('app.version', '1.0.0'),
            'requirements' => $this->installer->checkRequirements(),
            'requirementsPassed' => $this->installer->requirementsPassed(),
        ]);
    }

    public function showDatabase(Request $request): Response
    {
        if (! $this->preDbLicense->isVerified($request)) {
            return Inertia::render('Install/License', [
                'platformConfigured' => filled(config('licensing.platform_url')),
                'alreadyVerified' => false,
            ]);
        }

        return Inertia::render('Install/Database', [
            'databaseReady' => $this->databaseIsReady(),
        ]);
    }

    public function testDatabase(Request $request): JsonResponse
    {
        if (! $this->preDbLicense->isVerified($request)) {
            return response()->json([
                'success' => false,
                'message' => 'License verification is required before configuring the database.',
            ], 403);
        }

        $config = $this->validatedDatabaseConfig($request);

        $result = $this->installer->testDatabaseConnection($config);

        return response()->json($result);
    }

    public function storeDatabase(Request $request): RedirectResponse
    {
        $licenseKey = $this->preDbLicense->licenseKey($request);

        if ($licenseKey === null) {
            return to_route('install.license');
        }

        $config = $this->validatedDatabaseConfig($request);

        $result = $this->installer->testDatabaseConnection($config);

        if (! $result['success']) {
            return back()->withErrors(['database' => $result['message']])->withInput();
        }

        $this->installer->writeEnvDatabaseConfig($config);
        $this->installer->ensureAppKeyExists();
        $this->installer->runMigrations();
        $this->installer->ensureStorageLinkExists();

        // The database (and therefore license_states) exists for the
        // first time as of the migration above — replay real activation
        // through the normal, DB-backed LicenseService rather than trust
        // the pre-DB check as final. This reconfirms activation-limit/
        // domain state at the moment it actually matters and is safe to
        // call twice for the same domain: KMD-Platform's own activation
        // logic is idempotent per-domain (an already-active domain just
        // refreshes its metadata, never consumes a second activation
        // slot — confirmed by reading LicenseService::activate() in the
        // KMD-Platform codebase).
        $replay = $this->licenses->activate($licenseKey);

        if (! $replay['ok']) {
            $this->preDbLicense->clear($request);

            return to_route('install.license')->withErrors(['license_key' => $replay['message']]);
        }

        return to_route('install.application');
    }

    public function showApplication(): Response
    {
        if (! $this->databaseIsReady()) {
            return Inertia::render('Install/Database', ['databaseReady' => false]);
        }

        if (! $this->licenseIsActive()) {
            return Inertia::render('Install/License', [
                'platformConfigured' => filled(config('licensing.platform_url')),
                'alreadyVerified' => false,
            ]);
        }

        // The DB-backed LicenseState now confirms activation, so the
        // pre-DB session token has served its purpose — clear it rather
        // than let the plaintext key linger in session storage any
        // longer than needed.
        request()->session()->forget(['install.license_key', 'install.license_verified_at']);

        return Inertia::render('Install/Application', [
            'appName' => config('app.name'),
            'appUrl' => config('app.url'),
            'timezone' => config('app.timezone'),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function storeApplication(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'url' => ['required', 'url', 'max:255'],
            'timezone' => ['required', 'string', 'timezone'],
        ]);

        $this->installer->writeEnvAppConfig($validated);
        $this->installer->applyApplicationName($validated['name']);

        return to_route('install.admin');
    }

    public function showAdmin(): Response
    {
        if (! $this->databaseIsReady()) {
            return Inertia::render('Install/Database', ['databaseReady' => false]);
        }

        if (! $this->licenseIsActive()) {
            return Inertia::render('Install/License', [
                'platformConfigured' => filled(config('licensing.platform_url')),
                'alreadyVerified' => false,
            ]);
        }

        return Inertia::render('Install/Admin');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        if (! $this->databaseIsReady()) {
            return to_route('install.license');
        }

        if (InstallationState::isInstalled()) {
            return to_route('install.complete');
        }

        if (! $this->licenseIsActive()) {
            return to_route('install.license');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $admin = DB::transaction(function () use ($validated) {
            // A concurrent double-submit both passing the isInstalled()
            // check above is closed by this row lock — only one request
            // can hold it, and the second sees installed_at already set.
            InstallationState::query()->lockForUpdate()->first();

            if (InstallationState::isInstalled()) {
                return null;
            }

            $this->installer->seedRolesAndPermissions();
            $admin = $this->installer->createSuperAdmin($validated);
            $this->installer->finalize($admin);

            return $admin;
        });

        if (! $admin) {
            return to_route('install.complete');
        }

        Auth::login($admin);

        return to_route('install.complete');
    }

    public function complete(): Response
    {
        return Inertia::render('Install/Complete', [
            'docsUrl' => SiteSetting::current()->docs_url,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedDatabaseConfig(Request $request): array
    {
        return $request->validate([
            'driver' => ['required', 'in:mysql,sqlite,pgsql'],
            'host' => ['required_unless:driver,sqlite', 'nullable', 'string', 'max:255'],
            'port' => ['nullable', 'string', 'max:10'],
            'database' => ['required', 'string', 'max:255'],
            'username' => ['required_unless:driver,sqlite', 'nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * Checking only `users` let a partially-failed migration batch look
     * "ready" — MySQL DDL isn't transactional, so migrations before the
     * failure point stayed applied (including `users`) while everything
     * after it, up through `site_settings`, never ran. That let a real
     * user reach the Application step and hit a *different*, more
     * confusing "table doesn't exist" error instead of the real one.
     * `site_settings` is the last table the very next step depends on,
     * so this only passes once the whole batch actually completed.
     */
    private function databaseIsReady(): bool
    {
        try {
            return Schema::hasTable('users') && Schema::hasTable('site_settings');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Deliberately the same "KMD-Platform actually confirmed this" bar
     * {@see EnsureLicenseIsActive} uses at runtime —
     * a license row existing isn't enough; LicenseService::activate()
     * already followed it up with a real validation call, so by the time
     * this is checked, `last_check_outcome` reflects a genuine response
     * from KMD-Platform, not just a locally-typed key nobody verified.
     */
    private function licenseIsActive(): bool
    {
        return LicenseState::current()->isCurrentlyValid();
    }
}
