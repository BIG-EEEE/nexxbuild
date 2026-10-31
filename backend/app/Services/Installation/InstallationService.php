<?php

namespace App\Services\Installation;

use App\Models\InstallationState;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StatusServiceSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PDO;
use PDOException;

/**
 * Everything the installer needs to turn an unconfigured deployment into
 * a real, usable KMD platform (M14). No new auth system, no new settings
 * system, no new seed logic — this only orchestrates the existing User
 * model, RolePermissionSeeder, and SiteSetting.
 */
class InstallationService
{
    /**
     * @return array<int, array{key: string, label: string, status: 'pass'|'warning'|'fail', message: string}>
     */
    public function checkRequirements(): array
    {
        $checks = [];

        $minimumPhp = $this->minimumPhpVersion();
        $phpOk = version_compare(PHP_VERSION, $minimumPhp, '>=');
        $checks[] = [
            'key' => 'php_version',
            'label' => 'PHP version',
            'status' => $phpOk ? 'pass' : 'fail',
            'message' => $phpOk
                ? 'PHP '.PHP_VERSION." meets the minimum requirement ({$minimumPhp}+)."
                : 'PHP '.PHP_VERSION." is below the minimum required version ({$minimumPhp}+).",
        ];

        foreach (['pdo', 'mbstring', 'openssl', 'tokenizer', 'ctype', 'json', 'bcmath', 'fileinfo'] as $extension) {
            $loaded = extension_loaded($extension);
            $checks[] = [
                'key' => "ext_{$extension}",
                'label' => 'PHP extension: '.$extension,
                'status' => $loaded ? 'pass' : 'fail',
                'message' => $loaded
                    ? "The {$extension} extension is available."
                    : "The {$extension} extension is required but not enabled.",
            ];
        }

        $availableDrivers = PDO::getAvailableDrivers();
        $hasSqlDriver = array_intersect(['mysql', 'sqlite', 'pgsql'], $availableDrivers) !== [];
        $checks[] = [
            'key' => 'db_driver',
            'label' => 'Database driver',
            'status' => $hasSqlDriver ? 'pass' : 'fail',
            'message' => $hasSqlDriver
                ? 'At least one supported database driver ('.implode(', ', $availableDrivers).') is available.'
                : 'No supported PDO database driver (mysql/sqlite/pgsql) is available.',
        ];

        foreach ([
            'storage' => storage_path(),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ] as $label => $path) {
            $writable = is_dir($path) && is_writable($path);
            $checks[] = [
                'key' => 'writable_'.str_replace('/', '_', $label),
                'label' => $label.' directory writable',
                'status' => $writable ? 'pass' : 'fail',
                'message' => $writable
                    ? "{$path} is writable."
                    : "{$path} is not writable by the web server.",
            ];
        }

        $envWritable = ! file_exists(base_path('.env')) || is_writable(base_path('.env'));
        $checks[] = [
            'key' => 'env_writable',
            'label' => 'Environment file writable',
            'status' => $envWritable ? 'pass' : 'warning',
            'message' => $envWritable
                ? 'The .env file can be created or updated by the installer.'
                : 'The .env file exists but is not writable — database/app settings will need to be configured manually.',
        ];

        return $checks;
    }

    public function requirementsPassed(): bool
    {
        return collect($this->checkRequirements())->every(fn (array $check) => $check['status'] !== 'fail');
    }

    /**
     * Read from composer.json's own `require.php` constraint rather than
     * a hardcoded literal — the project's actual requirement, not a
     * guess that can quietly drift out of sync with it.
     */
    private function minimumPhpVersion(): string
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);
        $constraint = $composer['require']['php'] ?? '^8.2';

        return ltrim($constraint, '^~>=');
    }

    /**
     * A raw PDO probe, deliberately outside Laravel's own DB layer — this
     * has to work against credentials that were never in config/database
     * to begin with, and must never depend on (or mutate) the app's
     * already-booted connection.
     *
     * @param  array<string, mixed>  $config
     * @return array{success: bool, message: string}
     */
    public function testDatabaseConnection(array $config): array
    {
        $driver = $config['driver'] ?? 'mysql';

        try {
            if ($driver === 'sqlite') {
                $path = $config['database'] ?? database_path('database.sqlite');

                // ':memory:' (and no path at all) needs no file on disk —
                // only a real file path needs to exist before PDO can open it.
                if ($path !== ':memory:' && $path !== '' && ! file_exists($path)) {
                    touch($path);
                }
                new PDO('sqlite:'.$path);

                return ['success' => true, 'message' => 'SQLite database file is reachable.'];
            }

            $dsn = sprintf(
                '%s:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $driver,
                $config['host'] ?? '127.0.0.1',
                $config['port'] ?? '3306',
                $config['database'] ?? ''
            );

            new PDO($dsn, $config['username'] ?? '', $config['password'] ?? '', [
                PDO::ATTR_TIMEOUT => 5,
            ]);

            return ['success' => true, 'message' => 'Successfully connected to the database.'];
        } catch (PDOException $e) {
            // The raw driver message can leak host/credentials shape —
            // report a stable, human-readable reason instead of the
            // exception text (installer §"no stack traces").
            return ['success' => false, 'message' => $this->humanizeConnectionError($e)];
        }
    }

    private function humanizeConnectionError(PDOException $e): string
    {
        $message = $e->getMessage();

        return match (true) {
            str_contains($message, 'Unknown database') => 'That database does not exist yet — create it first, or check the name for typos.',
            str_contains($message, 'Access denied') => 'Access denied — check the username and password.',
            str_contains($message, 'could not find driver') => 'The required database driver is not installed on this server.',
            str_contains($message, 'Connection refused'), str_contains($message, 'timed out') => 'Could not reach the database host — check the host and port, and that the database server is running.',
            default => 'Could not connect to the database with the details provided.',
        };
    }

    /**
     * Writes the tested, working database config to .env and updates the
     * booted app's own config for the remainder of this request, so the
     * migration step immediately below can use it without a restart.
     *
     * @param  array<string, mixed>  $config
     */
    public function writeEnvDatabaseConfig(array $config): void
    {
        $driver = $config['driver'] ?? 'mysql';

        $this->writeEnvValues([
            'DB_CONNECTION' => $driver,
            'DB_HOST' => $config['host'] ?? '127.0.0.1',
            'DB_PORT' => $config['port'] ?? ($driver === 'pgsql' ? '5432' : '3306'),
            'DB_DATABASE' => $driver === 'sqlite' ? ($config['database'] ?? database_path('database.sqlite')) : ($config['database'] ?? ''),
            'DB_USERNAME' => $config['username'] ?? '',
            'DB_PASSWORD' => $config['password'] ?? '',
        ]);

        config([
            'database.default' => $driver,
            "database.connections.{$driver}.host" => $config['host'] ?? '127.0.0.1',
            "database.connections.{$driver}.port" => $config['port'] ?? null,
            "database.connections.{$driver}.database" => $driver === 'sqlite'
                ? ($config['database'] ?? database_path('database.sqlite'))
                : ($config['database'] ?? ''),
            "database.connections.{$driver}.username" => $config['username'] ?? '',
            "database.connections.{$driver}.password" => $config['password'] ?? '',
        ]);

        DB::purge($driver);
    }

    /**
     * @param  array{name: string, url: string, timezone: string}  $config
     */
    public function writeEnvAppConfig(array $config): void
    {
        $this->writeEnvValues([
            'APP_NAME' => '"'.$config['name'].'"',
            'APP_URL' => $config['url'],
            'APP_TIMEZONE' => $config['timezone'],
            // Force-written regardless of whatever the starting .env had —
            // this app is installer-driven and self-hosted, and a real
            // customer completing setup should never end up running with
            // debug mode on and stack traces reaching visitors just
            // because their starting .env (copied from .env.example)
            // happened to still say APP_DEBUG=true.
            'APP_ENV' => 'production',
            'APP_DEBUG' => 'false',
        ]);

        config([
            'app.name' => $config['name'],
            'app.url' => $config['url'],
            'app.timezone' => $config['timezone'],
            'app.env' => 'production',
            'app.debug' => false,
        ]);
    }

    public function ensureAppKeyExists(): void
    {
        if (filled(config('app.key'))) {
            return;
        }

        Artisan::call('key:generate', ['--force' => true]);
    }

    public function runMigrations(): void
    {
        Artisan::call('migrate', ['--force' => true]);
    }

    /**
     * Most shared-hosting customers installing this package have no SSH
     * access at all, so `php artisan storage:link` can never be "just
     * run it yourself" — the installer has to do it, or uploaded media
     * silently 404 forever with no way for a non-technical buyer to fix
     * it (a real deployment hit exactly this). Defensive against
     * `public/storage` already existing as a real directory rather than
     * a symlink: an older release package once shipped one by mistake
     * (robocopy dereferencing the dev symlink into a zip), so this only
     * ever replaces an empty leftover, never anything with real content.
     */
    public function ensureStorageLinkExists(?string $link = null, ?string $target = null): void
    {
        $link ??= public_path('storage');
        $target ??= storage_path('app/public');

        if (is_link($link) && readlink($link) === $target) {
            return;
        }

        if (file_exists($link) || is_link($link)) {
            if (! is_dir($link) || $this->directoryHasRealContent($link)) {
                return;
            }

            if (is_link($link)) {
                unlink($link);
            } else {
                // directoryHasRealContent() ignores a leftover .gitignore, but rmdir() cannot remove a
                // directory that still holds one. Found on Linux; on Windows this path is not exercised.
                @unlink($link.'/.gitignore');
                rmdir($link);
            }
        }

        // Some shared hosts disable PHP's symlink()/link() outright
        // (confirmed live: works on one of this studio's own domains,
        // throws "Call to undefined function symlink()" on another, same
        // host, same account). PHP 8's fatal error for a genuinely
        // undefined function isn't a warning — @-suppression does
        // nothing for it — so this checks first rather than crashing the
        // whole install over an optional convenience step.
        //
        // Where that's the case, the exact same restriction usually
        // doesn't extend to exec() shelling out to the OS's own `ln -s`
        // — disable_functions targets specific PHP functions, not the
        // shell binary a subprocess runs. That gets a real symlink (and
        // therefore fast, direct-from-Apache file serving) on hosts that
        // would otherwise silently fall back to serving every file
        // through PHP via StorageFallbackController — confirmed live:
        // ~2.2s per image through the PHP fallback vs. effectively
        // instant through a real symlink.
        if (function_exists('symlink')) {
            @symlink($target, $link);

            return;
        }

        if (function_exists('exec')) {
            @exec('ln -s '.escapeshellarg($target).' '.escapeshellarg($link).' 2>&1');
        }

        // Neither path worked (both disabled, or `ln` itself unavailable)
        // — StorageFallbackController serves files through PHP instead.
        // Slower, but correct.
    }

    private function directoryHasRealContent(string $directory): bool
    {
        foreach (scandir($directory) ?: [] as $entry) {
            if (in_array($entry, ['.', '..', '.gitignore'], true)) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function seedRolesAndPermissions(): void
    {
        Artisan::call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
        Artisan::call('db:seed', ['--class' => StatusServiceSeeder::class, '--force' => true]);
    }

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function createSuperAdmin(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole('Super Admin');

        return $user;
    }

    public function applyApplicationName(string $name): void
    {
        $settings = SiteSetting::current();
        $settings->update(['brand_name' => $name, 'short_name' => $name]);
    }

    public function finalize(User $admin): void
    {
        InstallationState::query()->updateOrCreate([], [
            'installed_at' => now(),
            'installed_by' => $admin->id,
            'app_version' => config('app.version', '1.0.0'),
        ]);
    }

    /**
     * Rewrites specific KEY=value lines in .env, preserving everything
     * else. Values are quoted only when they contain whitespace — never
     * logged, never echoed back to the client.
     *
     * @param  array<string, string>  $values
     */
    private function writeEnvValues(array $values): void
    {
        $path = base_path('.env');
        $contents = file_exists($path) ? file_get_contents($path) : '';
        $contents = $contents === false ? '' : $contents;

        foreach ($values as $key => $value) {
            $needsQuotes = str_contains((string) $value, ' ') && ! str_starts_with((string) $value, '"');
            $formatted = $needsQuotes ? '"'.$value.'"' : $value;
            $pattern = '/^'.preg_quote($key, '/').'=.*/m';

            if (preg_match($pattern, $contents)) {
                $contents = preg_replace($pattern, "{$key}={$formatted}", $contents);
            } else {
                $contents = rtrim($contents)."\n{$key}={$formatted}\n";
            }
        }

        file_put_contents($path, $contents);
    }
}
