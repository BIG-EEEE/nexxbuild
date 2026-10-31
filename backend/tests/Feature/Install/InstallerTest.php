<?php

namespace Tests\Feature\Install;

use App\Models\InstallationState;
use App\Models\LicenseState;
use App\Models\User;
use App\Services\Installation\InstallationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ForceFileSessionForInstaller forces cache.default to the real 'file'
     * store for every /install/* request (session/cache can't be
     * DB-backed before a database exists) — its rate-limiter hit counts
     * persist as real files on disk across test methods, since
     * RefreshDatabase only resets the database. Without this, a growing
     * number of installer tests in this class eventually trip the real
     * throttle:20,1 on the install route group and every later test
     * starts failing with 429s that have nothing to do with what they're
     * actually testing.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Cache::store('file')->flush();
    }

    private function markUninstalled(): void
    {
        InstallationState::query()->delete();
    }

    /**
     * The base TestCase already activates a valid test license by default
     * for every test (same reasoning as markUninstalled()'s counterpart)
     * — kept here as a no-op-safe, explicit call at the top of tests that
     * specifically depend on it, so those tests read correctly on their
     * own without relying on an implicit global default.
     */
    private function activateValidLicense(): void
    {
        LicenseState::current()->update([
            'license_key' => 'TEST-LICENSE-KEY',
            'domain' => 'localhost',
            'activated_at' => now(),
            'status' => 'active',
            'last_validated_at' => now(),
            'last_checked_at' => now(),
            'last_check_outcome' => 'valid',
        ]);
    }

    /**
     * The opposite: tests about the license gate itself need to start
     * from the same blank state a genuinely fresh install would have,
     * not the base TestCase's default valid license.
     */
    private function markLicenseInactive(): void
    {
        LicenseState::current()->update([
            'license_key' => null,
            'domain' => null,
            'activated_at' => null,
            'status' => null,
            'last_validated_at' => null,
            'last_checked_at' => null,
            'last_check_outcome' => null,
        ]);
    }

    /**
     * M18 §B — license verification now happens before any database
     * exists, so most steps past it require a pre-DB session marker
     * rather than a LicenseState row. Simulates a completed
     * PreDbLicenseVerifier::verify() call directly, the same way
     * activateValidLicense() simulates a completed (post-DB) activation,
     * so tests about later steps don't have to re-exercise the real
     * KMD-Platform HTTP call every time.
     */
    private function withVerifiedPreDbLicense(string $key = 'TEST-LICENSE-KEY', ?string $verifiedAt = null): TestCase
    {
        // ForceFileSessionForInstaller swaps session.driver to 'file' for
        // every /install/* request (the DB-backed default doesn't exist
        // pre-database) -- match that here, or this writes to the
        // test-only 'array' driver's store while the actual request
        // resolves an entirely different 'file' driver store, and never
        // sees this data at all.
        config(['session.driver' => 'file']);

        return $this->withSession([
            'install.license_key' => Crypt::encryptString($key),
            'install.license_verified_at' => ($verifiedAt ?? now()->toIso8601String()),
        ]);
    }

    public function test_an_uninstalled_application_redirects_every_normal_route_to_the_installer(): void
    {
        $this->markUninstalled();

        $this->get('/')->assertRedirect('/install');
        $this->get('/portal')->assertRedirect('/install');
    }

    public function test_an_installed_application_blocks_the_installer_routes(): void
    {
        // The base TestCase already marks the app installed by default.
        $this->get('/install')->assertRedirect('/');
        $this->get('/install/database')->assertRedirect('/');
        $this->get('/install/admin')->assertRedirect('/');
    }

    public function test_the_welcome_step_is_reachable_when_not_installed(): void
    {
        $this->markUninstalled();

        $this->withVerifiedPreDbLicense()
            ->get('/install')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Install/Welcome')
                ->has('requirements')
                ->where('requirementsPassed', true));
    }

    public function test_the_welcome_step_renders_the_license_step_instead_when_not_yet_verified(): void
    {
        // M18 §B — license verification is the first step now: reaching
        // "/install" without having verified one yet must render License
        // in place, never Welcome/requirements.
        $this->markUninstalled();

        $this->get('/install')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Install/License'));
    }

    public function test_the_welcome_step_still_renders_when_site_settings_does_not_exist_yet(): void
    {
        $this->markUninstalled();
        $this->withVerifiedPreDbLicense();

        // Guards a real production incident: resources/views/app.blade.php
        // queries SiteSetting::current() unconditionally to render the HTML
        // shell every page (including this one) goes through. On a
        // genuinely fresh database that query throws, taking the whole
        // installer down with an unrecoverable 500 before a customer could
        // even see the Welcome page. Every other test in this class uses
        // RefreshDatabase, which always leaves a fully migrated schema, so
        // this never surfaced until a real deployment hit it. Dropping
        // site_settings reproduces the real failure mode directly: a
        // database connection that works but doesn't have the table the
        // shell template needs yet.
        Schema::drop('site_settings');

        $this->get('/install')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Install/Welcome'));
    }

    /**
     * Some environments (notably Windows without Developer Mode / admin
     * rights) block unprivileged symlink() calls outright — a local
     * platform limitation, not something this test is meant to catch.
     * Production always runs on Linux, where this just works.
     */
    private function skipIfSymlinksUnsupported(): void
    {
        $target = storage_path('framework/testing/disks/symlink-capability-check-target');
        $link = storage_path('framework/testing/disks/symlink-capability-check-link');
        File::ensureDirectoryExists($target);
        @unlink($link);

        $supported = @symlink($target, $link) !== false;

        @unlink($link);
        File::deleteDirectory($target);

        if (! $supported) {
            $this->markTestSkipped('This environment does not permit creating symlinks.');
        }
    }

    public function test_installer_creates_the_storage_symlink_on_a_fresh_deployment(): void
    {
        $this->skipIfSymlinksUnsupported();

        $base = storage_path('framework/testing/disks/storage-link-fresh');
        File::deleteDirectory($base);
        File::makeDirectory("{$base}/target", recursive: true);

        $link = "{$base}/public-storage";

        app(InstallationService::class)->ensureStorageLinkExists($link, "{$base}/target");

        $this->assertTrue(is_link($link));
        $this->assertSame(realpath("{$base}/target"), realpath(readlink($link)));

        File::deleteDirectory($base);
    }

    public function test_installer_replaces_an_empty_leftover_storage_directory_with_a_real_symlink(): void
    {
        // Guards a real packaging bug: an earlier release zip shipped
        // public/storage as a real directory (robocopy dereferenced the
        // dev machine's own symlink instead of skipping it), so
        // customers got a frozen, disconnected copy that new uploads
        // could never reach. The fix must still work when that broken,
        // *empty* directory is what's sitting there.
        $this->skipIfSymlinksUnsupported();

        $base = storage_path('framework/testing/disks/storage-link-leftover');
        File::deleteDirectory($base);
        File::makeDirectory("{$base}/target", recursive: true);
        File::makeDirectory("{$base}/public-storage", recursive: true);
        File::put("{$base}/public-storage/.gitignore", "*\n!.gitignore\n");

        $link = "{$base}/public-storage";

        app(InstallationService::class)->ensureStorageLinkExists($link, "{$base}/target");

        $this->assertTrue(is_link($link));

        File::deleteDirectory($base);
    }

    public function test_installer_refuses_to_replace_a_storage_directory_that_has_real_content(): void
    {
        // Never silently destroy files that aren't ours to delete —
        // if this directory somehow has real content, leave it alone
        // rather than guessing.
        $base = storage_path('framework/testing/disks/storage-link-occupied');
        File::deleteDirectory($base);
        File::makeDirectory("{$base}/target", recursive: true);
        File::makeDirectory("{$base}/public-storage/media", recursive: true);
        File::put("{$base}/public-storage/media/real-upload.jpg", 'not empty');

        $link = "{$base}/public-storage";

        app(InstallationService::class)->ensureStorageLinkExists($link, "{$base}/target");

        $this->assertFalse(is_link($link));
        $this->assertTrue(File::exists("{$base}/public-storage/media/real-upload.jpg"));

        File::deleteDirectory($base);
    }

    public function test_requirements_report_the_actual_php_version_as_passing(): void
    {
        $this->markUninstalled();

        $this->withVerifiedPreDbLicense()->get('/install')->assertInertia(fn ($page) => $page->where(
            'requirements',
            fn ($requirements) => collect($requirements)->firstWhere('key', 'php_version')['status'] === 'pass'
        ));
    }

    public function test_database_connection_test_is_blocked_without_pre_database_license_verification(): void
    {
        $this->markUninstalled();

        $this->postJson('/install/database/test', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '3306',
            'database' => 'anything',
            'username' => 'anything',
            'password' => 'anything',
        ])->assertStatus(403)->assertJson(['success' => false]);
    }

    public function test_database_connection_test_reports_failure_for_bad_credentials(): void
    {
        $this->markUninstalled();
        $this->withVerifiedPreDbLicense();

        $response = $this->postJson('/install/database/test', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => '3306',
            'database' => 'definitely_not_a_real_database_xyz',
            'username' => 'nope',
            'password' => 'nope',
        ]);

        $response->assertOk()->assertJson(['success' => false]);
    }

    public function test_database_connection_test_succeeds_against_the_real_test_database(): void
    {
        $this->markUninstalled();
        $this->withVerifiedPreDbLicense();

        $driver = config('database.default');
        $connection = config("database.connections.{$driver}");

        $response = $this->postJson('/install/database/test', [
            'driver' => $driver,
            'host' => $connection['host'] ?? '127.0.0.1',
            'port' => (string) ($connection['port'] ?? '3306'),
            'database' => $connection['database'] ?? database_path('database.sqlite'),
            'username' => $connection['username'] ?? '',
            'password' => $connection['password'] ?? '',
        ]);

        $response->assertOk()->assertJson(['success' => true]);
    }

    public function test_a_super_admin_can_be_created_and_receives_the_super_admin_role(): void
    {
        $this->markUninstalled();
        $this->activateValidLicense();
        Role::findOrCreate('Super Admin');

        $response = $this->post('/install/admin', [
            'name' => 'Real Owner',
            'email' => 'owner@example.com',
            'password' => 'a-real-password',
            'password_confirmation' => 'a-real-password',
        ]);

        $response->assertRedirect('/install/complete');

        $admin = User::where('email', 'owner@example.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('Super Admin'));
        $this->assertTrue($admin->can('manage-settings'));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_creating_the_super_admin_locks_the_installer(): void
    {
        $this->markUninstalled();
        $this->activateValidLicense();
        Role::findOrCreate('Super Admin');

        $this->post('/install/admin', [
            'name' => 'Real Owner',
            'email' => 'owner@example.com',
            'password' => 'a-real-password',
            'password_confirmation' => 'a-real-password',
        ]);

        $this->assertTrue(InstallationState::isInstalled());

        // A second visit to any installer route is now blocked.
        $this->get('/install')->assertRedirect('/');
    }

    public function test_the_installer_cannot_be_used_to_create_a_second_super_admin_after_installation(): void
    {
        // Already installed (default TestCase state).
        $response = $this->post('/install/admin', [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'a-real-password',
            'password_confirmation' => 'a-real-password',
        ]);

        $response->assertRedirect('/');
        $this->assertNull(User::where('email', 'intruder@example.com')->first());
    }

    public function test_admin_creation_requires_a_confirmed_password_and_valid_email(): void
    {
        $this->markUninstalled();
        $this->activateValidLicense();

        $this->post('/install/admin', [
            'name' => 'Real Owner',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertFalse(InstallationState::isInstalled());
    }

    public function test_no_super_admin_exists_before_installation_completes(): void
    {
        $this->markUninstalled();

        // The whole point of the installer — nothing pre-seeded.
        $this->assertSame(0, User::whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->count());
    }

    public function test_the_license_step_is_reachable_when_not_installed(): void
    {
        $this->markUninstalled();

        $this->get('/install/license')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Install/License'));
    }

    public function test_the_admin_step_is_blocked_without_an_active_license(): void
    {
        // The revenue-critical guard (M17.1): reaching /install/admin
        // directly, bypassing the License step's own redirect, must not
        // be a way around activation — the license is checked again here,
        // not just trusted because the previous step said so.
        $this->markUninstalled();
        $this->markLicenseInactive();

        $this->get('/install/admin')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Install/License'));
    }

    public function test_storing_the_admin_account_is_blocked_without_an_active_license(): void
    {
        $this->markUninstalled();
        $this->markLicenseInactive();
        Role::findOrCreate('Super Admin');

        $this->post('/install/admin', [
            'name' => 'Real Owner',
            'email' => 'owner@example.com',
            'password' => 'a-real-password',
            'password_confirmation' => 'a-real-password',
        ])->assertRedirect('/install/license');

        $this->assertNull(User::where('email', 'owner@example.com')->first());
        $this->assertFalse(InstallationState::isInstalled());
    }

    public function test_a_valid_license_key_verifies_pre_database_and_advances_to_requirements(): void
    {
        // M18 §B — verification pre-database only ever calls /activate
        // (no database exists yet for a /validate follow-up to hydrate),
        // and only ever writes to session, never to LicenseState — that
        // only happens later, once storeDatabase() replays real
        // activation after migrations run.
        $this->markUninstalled();
        $this->markLicenseInactive();

        Http::fake([
            '*/licenses/activate' => Http::response(['success' => true, 'data' => ['valid' => true]], 201),
        ]);

        $this->post('/install/license', ['license_key' => 'REAL-LICENSE-KEY'])
            ->assertRedirect('/install')
            ->assertSessionHas('install.license_key');

        $this->assertFalse(LicenseState::current()->isCurrentlyValid());

        Http::assertSentCount(1);
    }

    public function test_an_invalid_license_key_is_rejected_and_does_not_advance(): void
    {
        $this->markUninstalled();
        $this->markLicenseInactive();

        Http::fake([
            '*/licenses/activate' => Http::response([
                'success' => false,
                'error' => ['code' => 'license_not_found', 'message' => 'This license key was not found.'],
            ], 404),
        ]);

        $this->post('/install/license', ['license_key' => 'NOT-A-REAL-KEY'])
            ->assertRedirect()
            ->assertSessionHasErrors(['license_key']);

        $this->assertFalse(LicenseState::current()->isCurrentlyValid());
        $this->assertFalse($this->app['session']->has('install.license_key'));
    }

    public function test_a_licensing_server_timeout_pre_database_is_a_network_error_not_an_invalid_license(): void
    {
        $this->markUninstalled();
        $this->markLicenseInactive();

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $this->post('/install/license', ['license_key' => 'REAL-LICENSE-KEY'])
            ->assertRedirect()
            ->assertSessionHasErrors(['license_key' => 'Could not reach the licensing server. Please try again shortly.']);
    }

    /**
     * @return array<string, array{code: string, message: string}>
     */
    public static function rejectedPreDbLicenseResponses(): array
    {
        return [
            'expired' => ['code' => 'license_expired', 'message' => 'This license has expired.'],
            'wrong domain' => ['code' => 'domain_blacklisted', 'message' => 'This domain has been blocked from using this license.'],
            'activation limit reached' => ['code' => 'activation_limit_reached', 'message' => 'This license has reached its activation limit.'],
            'wrong product' => ['code' => 'product_mismatch', 'message' => 'This license is not valid for the requested product.'],
        ];
    }

    #[DataProvider('rejectedPreDbLicenseResponses')]
    public function test_a_rejected_license_response_blocks_pre_database_verification(string $code, string $message): void
    {
        $this->markUninstalled();
        $this->markLicenseInactive();

        Http::fake([
            '*/licenses/activate' => Http::response([
                'success' => false,
                'error' => ['code' => $code, 'message' => $message],
            ], 422),
        ]);

        $this->post('/install/license', ['license_key' => 'REAL-LICENSE-KEY'])
            ->assertSessionHasErrors(['license_key' => $message]);

        $this->assertFalse($this->app['session']->has('install.license_key'));
    }

    public function test_database_step_is_not_reachable_without_pre_database_license_verification(): void
    {
        // Direct URL access before verifying — every step past License
        // must fall back to rendering License in place, never trust that
        // the frontend hid the link.
        $this->markUninstalled();

        $this->get('/install/database')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Install/License'));
    }

    public function test_storing_database_config_is_blocked_by_direct_post_without_pre_database_license_verification(): void
    {
        $this->markUninstalled();

        $this->post('/install/database', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ])->assertRedirect('/install/license');
    }

    public function test_the_pre_database_license_verification_session_expires_after_its_ttl(): void
    {
        $this->markUninstalled();

        $this->withVerifiedPreDbLicense(verifiedAt: now()->subMinutes(31)->toIso8601String())
            ->get('/install/database')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Install/License'));
    }

    public function test_storing_database_config_replays_real_activation_and_persists_license_state(): void
    {
        // The only test in this class that exercises storeDatabase()'s
        // real side effects (.env writes, migrations, storage:link) --
        // InstallationService is mocked so this never touches the real
        // .env file on disk. testDatabaseConnection() is left real
        // (safe, read-only) so this still proves the controller's own
        // orchestration, including the post-migration license replay.
        $this->markUninstalled();
        $this->markLicenseInactive();
        $this->withVerifiedPreDbLicense('REAL-LICENSE-KEY');

        $this->mock(InstallationService::class, function ($mock) {
            $mock->shouldReceive('testDatabaseConnection')->andReturn(['success' => true, 'message' => 'ok']);
            $mock->shouldReceive('writeEnvDatabaseConfig')->once()->andReturnNull();
            $mock->shouldReceive('ensureAppKeyExists')->once()->andReturnNull();
            $mock->shouldReceive('runMigrations')->once()->andReturnNull();
            $mock->shouldReceive('ensureStorageLinkExists')->once()->andReturnNull();
        });

        Http::fake([
            '*/licenses/activate' => Http::response(['success' => true, 'data' => ['valid' => true]], 201),
            '*/licenses/validate' => Http::response(['success' => true, 'data' => [
                'valid' => true,
                'status' => 'active',
                'type' => 'single',
                'activations_used' => 1,
                'activations_limit' => 1,
            ]], 200),
        ]);

        $this->post('/install/database', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ])->assertRedirect('/install/application');

        $this->assertTrue(LicenseState::current()->isCurrentlyValid());
        $this->assertSame('REAL-LICENSE-KEY', LicenseState::current()->license_key);

        // The pre-DB session token isn't cleared until the DB-backed
        // LicenseState is actually consulted and confirms activation —
        // that happens on reaching the Application step, not the moment
        // storeDatabase() itself redirects there.
        $this->get('/install/application')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Install/Application'));

        $this->assertFalse($this->app['session']->has('install.license_key'));
    }

    public function test_storing_database_config_returns_to_license_step_when_replay_activation_fails(): void
    {
        $this->markUninstalled();
        $this->markLicenseInactive();
        $this->withVerifiedPreDbLicense('REAL-LICENSE-KEY');

        $this->mock(InstallationService::class, function ($mock) {
            $mock->shouldReceive('testDatabaseConnection')->andReturn(['success' => true, 'message' => 'ok']);
            $mock->shouldReceive('writeEnvDatabaseConfig')->once()->andReturnNull();
            $mock->shouldReceive('ensureAppKeyExists')->once()->andReturnNull();
            $mock->shouldReceive('runMigrations')->once()->andReturnNull();
            $mock->shouldReceive('ensureStorageLinkExists')->once()->andReturnNull();
        });

        Http::fake([
            '*/licenses/activate' => Http::response([
                'success' => false,
                'error' => ['code' => 'activation_limit_reached', 'message' => 'This license has reached its activation limit.'],
            ], 422),
        ]);

        $this->post('/install/database', [
            'driver' => 'sqlite',
            'database' => ':memory:',
        ])->assertRedirect('/install/license');

        $this->assertFalse(LicenseState::current()->isCurrentlyValid());
        $this->assertFalse($this->app['session']->has('install.license_key'));
    }
}
