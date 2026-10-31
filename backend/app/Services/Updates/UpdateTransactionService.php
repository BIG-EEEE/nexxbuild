<?php

namespace App\Services\Updates;

use App\Models\LicenseState;
use App\Models\UpdateHistory;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Orchestrates a single, safe update transaction end to end (M18 §D).
 * Runs synchronously within the request that triggered it -- v1
 * deliberately does not queue this, matching the simplicity of the
 * existing "Refresh license" action; large release packages could hit
 * PHP's max_execution_time, a documented limitation rather than a
 * silent one.
 *
 * "Better to refuse an update than corrupt a customer's installation" --
 * every failure past step 3 (backup taken) restores that backup before
 * returning. A failure that reaches AFTER migrate() has already
 * succeeded is a known, documented gap: Laravel migrations aren't
 * reliably auto-reversible for arbitrary third-party schema changes, so
 * rollback restores the application code but cannot safely undo an
 * already-applied migration. See the milestone's final report.
 */
class UpdateTransactionService
{
    public function __construct(
        private readonly UpdateClient $client,
        private readonly UpdateBackupService $backup,
        private readonly UpdateDownloadService $download,
        private readonly UpdateVerificationService $verification,
        private readonly UpdateExtractionService $extraction,
        private readonly UpdateApplicationService $application,
    ) {}

    public function run(User $initiatedBy): UpdateHistory
    {
        $currentVersion = (string) config('app.version', '1.0.0');
        $license = LicenseState::current();

        if (! $license->isCurrentlyValid()) {
            throw new RuntimeException('A valid, active license is required to install an update.');
        }

        $manifest = $this->client->check((string) $license->license_key, (string) $license->domain, $currentVersion);

        if ($manifest->networkError || ! $manifest->ok) {
            throw new RuntimeException($manifest->message ?? 'Unable to reach the update server.');
        }

        if (! $manifest->updateAvailable || $manifest->newVersion === null || $manifest->downloadUrl === null) {
            throw new RuntimeException('No update is currently available.');
        }

        $checksum = $this->client->checksum((string) $license->license_key);

        $history = UpdateHistory::create([
            'previous_version' => $currentVersion,
            'new_version' => $manifest->newVersion,
            'started_at' => now(),
            'status' => 'in_progress',
            'initiated_by' => $initiatedBy->id,
            'release_identifier' => $manifest->newVersion,
        ]);

        $backupPath = null;
        $downloadedFile = null;
        $extractedDir = null;

        Artisan::call('down', ['--secret' => Str::random(40)]);

        try {
            $backupPath = $this->backup->backupCurrentRelease();

            $downloadedFile = $this->download->download($manifest->downloadUrl);

            if (! $this->verification->verify($downloadedFile, $checksum->checksumSha256)) {
                throw new RuntimeException('The downloaded release failed checksum verification and was discarded.');
            }

            $extractedDir = storage_path('app/update-tmp/extracted_'.uniqid('', true));
            $this->extraction->extract($downloadedFile, $extractedDir);

            $this->application->apply($extractedDir);
            $this->application->installDependencies();
            $this->application->migrate();
            $this->application->clearCaches();
            $this->application->recordNewVersion($manifest->newVersion);

            $installedVersion = (string) config('app.version');

            if ($installedVersion !== $manifest->newVersion) {
                throw new RuntimeException('The installed version does not match the expected release after applying the update.');
            }

            $history->update(['status' => 'completed', 'completed_at' => now()]);
        } catch (Throwable $e) {
            $this->rollback($backupPath);

            $history->update([
                'status' => 'rolled_back',
                'completed_at' => now(),
                'failure_reason' => $this->scrub($e->getMessage(), (string) $license->license_key),
            ]);

            throw $e;
        } finally {
            if ($backupPath !== null) {
                $this->backup->discard($backupPath);
            }

            if ($downloadedFile !== null) {
                @unlink($downloadedFile);
            }

            if ($extractedDir !== null) {
                File::deleteDirectory($extractedDir);
            }

            Artisan::call('up');
        }

        return $history->fresh();
    }

    private function rollback(?string $backupPath): void
    {
        if ($backupPath !== null && File::isDirectory($backupPath)) {
            $this->backup->restore($backupPath);
        }
    }

    private function scrub(string $message, string $licenseKey): string
    {
        return $licenseKey === '' ? $message : str_replace($licenseKey, '[license key redacted]', $message);
    }
}
