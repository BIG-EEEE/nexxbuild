<?php

namespace App\Console\Commands;

use App\Services\Licensing\LicenseService;
use Illuminate\Console\Command;

/**
 * Periodic re-validation against KMD-Platform (M15) — scheduled at
 * `licensing.validation_interval_hours` in routes/console.php. A no-op
 * when no license is activated. Never lets a network failure escape as an
 * exception that could fail the scheduler run itself (M15 §Phase 9): a
 * temporary outage degrades the cached state gracefully via
 * LicenseService::refresh(), it doesn't throw.
 */
class ValidateLicense extends Command
{
    protected $signature = 'license:validate';

    protected $description = "Re-validate this installation's license against KMD-Platform.";

    public function handle(LicenseService $licenses): int
    {
        if (! $licenses->state()->isActivated()) {
            $this->info('No license is activated — nothing to validate.');

            return self::SUCCESS;
        }

        $result = $licenses->refresh();

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
