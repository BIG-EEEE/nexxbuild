<?php

namespace App\Console\Commands;

use App\Services\Updates\UpdateService;
use Illuminate\Console\Command;

/**
 * Scheduled, automatic -- but CHECK-only (M18 §D). Never calls
 * UpdateTransactionService; installing an update is always an explicit
 * Super Admin action taken from Platform → License.
 */
class CheckForUpdatesCommand extends Command
{
    protected $signature = 'updates:check';

    protected $description = 'Check KMD-Platform for a newer KMD Agency release (check only, never installs).';

    public function handle(UpdateService $updates): int
    {
        $result = $updates->checkForUpdate();

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
