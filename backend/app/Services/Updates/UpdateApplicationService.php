<?php

namespace App\Services\Updates;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Replaces only application release files, then brings the installation
 * up to date at the database/dependency/cache level (M18 §D). Preserves
 * `.env`, `storage/`, and the `public/storage` symlink by construction --
 * they are simply never in {@see UpdateBackupService::releasePaths()},
 * the exact same list this class copies from the extracted release.
 */
class UpdateApplicationService
{
    public function apply(string $extractedDir): void
    {
        foreach (UpdateBackupService::releasePaths() as $path) {
            $source = "{$extractedDir}/{$path}";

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

    public function installDependencies(): void
    {
        $result = Process::path(base_path())
            ->timeout(300)
            ->run(['composer', 'install', '--no-dev', '--optimize-autoloader', '--no-interaction']);

        if ($result->failed()) {
            throw new RuntimeException('composer install failed: '.$result->errorOutput());
        }
    }

    public function migrate(): void
    {
        // --force is required outside local/testing environments;
        // migrate:fresh and --seed are never used anywhere in this
        // class, by construction -- an update must never reset or
        // destroy existing data. Artisan::call() returns an exit code
        // rather than throwing on failure -- a real gap that would have
        // let a failed migration silently be reported as a successful
        // update, so the exit code is checked explicitly.
        $exitCode = Artisan::call('migrate', ['--force' => true]);

        if ($exitCode !== 0) {
            throw new RuntimeException('Database migration failed: '.Artisan::output());
        }
    }

    public function clearCaches(): void
    {
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        Artisan::call('route:clear');
    }

    /**
     * The one deliberate, targeted exception to "never touch .env"
     * during an update -- APP_VERSION is the one value in .env that
     * genuinely must change for the update to have actually happened,
     * and config('app.version') is otherwise the app's single source of
     * truth everywhere else. Every other line in .env is left
     * byte-for-byte untouched.
     */
    public function recordNewVersion(string $version): void
    {
        $path = base_path('.env');
        $contents = File::exists($path) ? File::get($path) : '';

        $pattern = '/^APP_VERSION=.*/m';
        $line = "APP_VERSION={$version}";

        $contents = preg_match($pattern, $contents)
            ? preg_replace($pattern, $line, $contents)
            : rtrim($contents)."\n{$line}\n";

        File::put($path, $contents);

        config(['app.version' => $version]);
    }
}
