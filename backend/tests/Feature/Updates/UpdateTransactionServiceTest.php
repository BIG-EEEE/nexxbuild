<?php

namespace Tests\Feature\Updates;

use App\Models\LicenseState;
use App\Models\UpdateHistory;
use App\Models\User;
use App\Services\Updates\UpdateApiResult;
use App\Services\Updates\UpdateApplicationService;
use App\Services\Updates\UpdateBackupService;
use App\Services\Updates\UpdateClient;
use App\Services\Updates\UpdateDownloadService;
use App\Services\Updates\UpdateExtractionService;
use App\Services\Updates\UpdateTransactionService;
use App\Services\Updates\UpdateVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

/**
 * UpdateBackupService/UpdateApplicationService operate on the real
 * base_path() -- this test mocks every collaborator so no real file
 * anywhere in this repository is ever touched, matching the plan's
 * explicit "never the actual repo" testing constraint. What's under
 * test here is UpdateTransactionService's own orchestration: the call
 * sequence, success/failure/rollback behavior, and UpdateHistory
 * record-keeping -- not the collaborators' own file I/O, which is
 * covered by their own real, non-mocked unit tests (checksum,
 * extraction) where doing so is actually safe.
 *
 * Artisan::call('down'/'up') are real, unmocked calls (they aren't
 * constructor dependencies of UpdateTransactionService) -- verified
 * directly via App::isDownForMaintenance() rather than mocked, and
 * always end back "up" by the end of every test since the service's
 * own finally block guarantees it regardless of success or failure.
 */
class UpdateTransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $fakeBackupPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();

        // rollback() re-verifies the backup path is a real directory
        // before restoring from it (defense against a corrupt/missing
        // backup) -- a fake, nonexistent path would make that check
        // legitimately refuse to restore, so a real (empty) temp
        // directory stands in for what backupCurrentRelease() would
        // actually return.
        $this->fakeBackupPath = storage_path('framework/testing/fake-backup-'.uniqid());
        File::ensureDirectoryExists($this->fakeBackupPath);

        LicenseState::current()->update([
            'license_key' => 'TEST-LICENSE-KEY',
            'domain' => 'localhost',
            'activated_at' => now(),
            'status' => 'active',
            'last_validated_at' => now(),
            'last_checked_at' => now(),
            'last_check_outcome' => 'valid',
        ]);

        config(['app.version' => '1.0.0']);

        Artisan::call('up'); // ensure a clean slate regardless of prior test state
    }

    protected function tearDown(): void
    {
        Artisan::call('up'); // never leave the app down for a later test
        File::deleteDirectory($this->fakeBackupPath);

        parent::tearDown();
    }

    private function availableManifest(): UpdateApiResult
    {
        return new UpdateApiResult(
            ok: true,
            newVersion: '1.1.0',
            updateAvailable: true,
            downloadUrl: 'https://hub.example/update/download/signed',
        );
    }

    public function test_a_successful_update_records_history_and_leaves_the_app_up(): void
    {
        $this->mock(UpdateClient::class, function ($mock) {
            $mock->shouldReceive('check')->once()->andReturn($this->availableManifest());
            $mock->shouldReceive('checksum')->once()->andReturn(new UpdateApiResult(ok: true, checksumSha256: 'abc123'));
        });
        $this->mock(UpdateBackupService::class, function ($mock) {
            $mock->shouldReceive('backupCurrentRelease')->once()->andReturn($this->fakeBackupPath);
            $mock->shouldReceive('discard')->once()->with($this->fakeBackupPath);
            $mock->shouldNotReceive('restore');
        });
        $this->mock(UpdateDownloadService::class, function ($mock) {
            $mock->shouldReceive('download')->once()->andReturn('/tmp/fake-download.zip');
        });
        $this->mock(UpdateVerificationService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn(true);
        });
        $this->mock(UpdateExtractionService::class, function ($mock) {
            $mock->shouldReceive('extract')->once();
        });
        $this->mock(UpdateApplicationService::class, function ($mock) {
            $mock->shouldReceive('apply')->once();
            $mock->shouldReceive('installDependencies')->once();
            $mock->shouldReceive('migrate')->once();
            $mock->shouldReceive('clearCaches')->once();
            $mock->shouldReceive('recordNewVersion')->once()->with('1.1.0')
                ->andReturnUsing(fn () => config(['app.version' => '1.1.0']));
        });

        $history = app(UpdateTransactionService::class)->run($this->admin);

        $this->assertSame('completed', $history->status);
        $this->assertSame('1.0.0', $history->previous_version);
        $this->assertSame('1.1.0', $history->new_version);
        $this->assertSame($this->admin->id, $history->initiated_by);
        $this->assertNotNull($history->completed_at);
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_a_checksum_failure_rolls_back_and_never_applies_anything(): void
    {
        $this->mock(UpdateClient::class, function ($mock) {
            $mock->shouldReceive('check')->once()->andReturn($this->availableManifest());
            $mock->shouldReceive('checksum')->once()->andReturn(new UpdateApiResult(ok: true, checksumSha256: 'expected'));
        });
        $this->mock(UpdateBackupService::class, function ($mock) {
            $mock->shouldReceive('backupCurrentRelease')->once()->andReturn($this->fakeBackupPath);
            $mock->shouldReceive('restore')->once()->with($this->fakeBackupPath);
            $mock->shouldReceive('discard')->once();
        });
        $this->mock(UpdateDownloadService::class, function ($mock) {
            $mock->shouldReceive('download')->once()->andReturn('/tmp/fake-download.zip');
        });
        $this->mock(UpdateVerificationService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn(false);
        });
        $this->mock(UpdateExtractionService::class, function ($mock) {
            $mock->shouldNotReceive('extract');
        });
        $this->mock(UpdateApplicationService::class, function ($mock) {
            $mock->shouldNotReceive('apply');
            $mock->shouldNotReceive('migrate');
        });

        try {
            app(UpdateTransactionService::class)->run($this->admin);
            $this->fail('Expected the transaction to throw on checksum failure.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('checksum', $e->getMessage());
        }

        $history = UpdateHistory::query()->latest('started_at')->first();
        $this->assertSame('rolled_back', $history->status);
        $this->assertNotNull($history->failure_reason);
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_a_migration_failure_rolls_back(): void
    {
        $this->mock(UpdateClient::class, function ($mock) {
            $mock->shouldReceive('check')->once()->andReturn($this->availableManifest());
            $mock->shouldReceive('checksum')->once()->andReturn(new UpdateApiResult(ok: true, checksumSha256: 'abc123'));
        });
        $this->mock(UpdateBackupService::class, function ($mock) {
            $mock->shouldReceive('backupCurrentRelease')->once()->andReturn($this->fakeBackupPath);
            $mock->shouldReceive('restore')->once()->with($this->fakeBackupPath);
            $mock->shouldReceive('discard')->once();
        });
        $this->mock(UpdateDownloadService::class, function ($mock) {
            $mock->shouldReceive('download')->once()->andReturn('/tmp/fake-download.zip');
        });
        $this->mock(UpdateVerificationService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn(true);
        });
        $this->mock(UpdateExtractionService::class, function ($mock) {
            $mock->shouldReceive('extract')->once();
        });
        $this->mock(UpdateApplicationService::class, function ($mock) {
            $mock->shouldReceive('apply')->once();
            $mock->shouldReceive('installDependencies')->once();
            $mock->shouldReceive('migrate')->once()->andThrow(new RuntimeException('Database migration failed: a real error'));
            $mock->shouldNotReceive('recordNewVersion');
        });

        try {
            app(UpdateTransactionService::class)->run($this->admin);
            $this->fail('Expected the transaction to throw on migration failure.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('migration failed', $e->getMessage());
        }

        $history = UpdateHistory::query()->latest('started_at')->first();
        $this->assertSame('rolled_back', $history->status);
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_no_update_available_never_enters_maintenance_mode_or_records_history(): void
    {
        $this->mock(UpdateClient::class, function ($mock) {
            $mock->shouldReceive('check')->once()->andReturn(
                new UpdateApiResult(ok: true, newVersion: '1.0.0', updateAvailable: false),
            );
            $mock->shouldNotReceive('checksum');
        });
        $this->mock(UpdateBackupService::class, fn ($mock) => $mock->shouldNotReceive('backupCurrentRelease'));

        try {
            app(UpdateTransactionService::class)->run($this->admin);
            $this->fail('Expected the transaction to refuse when no update is available.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('No update is currently available', $e->getMessage());
        }

        $this->assertSame(0, UpdateHistory::query()->count());
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_the_license_key_never_appears_in_a_recorded_failure_reason(): void
    {
        $this->mock(UpdateClient::class, function ($mock) {
            $mock->shouldReceive('check')->once()->andReturn($this->availableManifest());
            $mock->shouldReceive('checksum')->once()->andReturn(new UpdateApiResult(ok: true, checksumSha256: 'abc123'));
        });
        $this->mock(UpdateBackupService::class, function ($mock) {
            $mock->shouldReceive('backupCurrentRelease')->once()->andReturn($this->fakeBackupPath);
            $mock->shouldReceive('restore')->once();
            $mock->shouldReceive('discard')->once();
        });
        $this->mock(UpdateDownloadService::class, function ($mock) {
            $mock->shouldReceive('download')->once()->andThrow(
                new RuntimeException('Failed to reach https://hub.example/?license_key=TEST-LICENSE-KEY'),
            );
        });

        try {
            app(UpdateTransactionService::class)->run($this->admin);
        } catch (RuntimeException) {
            // expected
        }

        $history = UpdateHistory::query()->latest('started_at')->first();
        $this->assertStringNotContainsString('TEST-LICENSE-KEY', (string) $history->failure_reason);
        $this->assertStringContainsString('[license key redacted]', (string) $history->failure_reason);
    }
}
