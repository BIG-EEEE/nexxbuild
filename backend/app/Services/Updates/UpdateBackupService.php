<?php

namespace App\Services\Updates;

use Illuminate\Support\Facades\File;

/**
 * Backs up (and restores) only application release files -- never
 * customer data (M18 §D). `.env`, `storage/`, and the `public/storage`
 * symlink are never in this list, so they're never at risk from an
 * update regardless of what else fails.
 */
class UpdateBackupService
{
    /**
     * The exact set of paths an update transaction ever touches --
     * shared by backup, restore, and apply so the three are always
     * symmetric by construction. Relative to base_path().
     *
     * @return list<string>
     */
    public static function releasePaths(): array
    {
        return ['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'composer.json', 'composer.lock', 'artisan'];
    }

    public function backupCurrentRelease(): string
    {
        $destination = storage_path('app/update-backups/'.now()->format('Y-m-d_His'));
        File::ensureDirectoryExists($destination);

        foreach (self::releasePaths() as $path) {
            $source = base_path($path);

            if (! File::exists($source)) {
                continue;
            }

            if (File::isDirectory($source)) {
                File::copyDirectory($source, "{$destination}/{$path}");
            } else {
                File::copy($source, "{$destination}/{$path}");
            }
        }

        return $destination;
    }

    public function restore(string $backupPath): void
    {
        foreach (self::releasePaths() as $path) {
            $source = "{$backupPath}/{$path}";

            if (! File::exists($source)) {
                continue;
            }

            $destination = base_path($path);

            if (File::isDirectory($source)) {
                File::deleteDirectory($destination);
                File::copyDirectory($source, $destination);
            } else {
                File::copy($source, $destination);
            }
        }
    }

    public function discard(string $backupPath): void
    {
        File::deleteDirectory($backupPath);
    }
}
