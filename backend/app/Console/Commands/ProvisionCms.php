<?php

namespace App\Console\Commands;

use App\Models\InstallationState;
use App\Models\User;
use App\Services\Installation\InstallationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates the first Super Admin and marks the instance as installed, for headless mode (no web
 * installer). Run once per environment, on the server, after `php artisan migrate`:
 *
 *   php artisan cms:provision --name="Full Name" --email=owner@example.org
 *
 * Without --password a strong random password is generated and shown ONCE in this terminal. It is
 * never written to a file or a log. Change it after the first sign-in.
 */
class ProvisionCms extends Command
{
    protected $signature = 'cms:provision
        {--name= : Full name of the first Super Admin}
        {--email= : Email address used to sign in}
        {--password= : Optional. Leave out to generate one (shown once)}';

    protected $description = 'Create the first Super Admin and mark this CMS instance as installed (headless mode)';

    public function handle(InstallationService $installer): int
    {
        if (InstallationState::isInstalled()) {
            $this->error('This instance is already provisioned. No account was created.');

            return self::FAILURE;
        }

        $name = trim((string) $this->option('name'));
        $email = trim((string) $this->option('email'));
        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Give --name and a valid --email.');

            return self::FAILURE;
        }
        if (User::query()->where('email', $email)->exists()) {
            $this->error('That email already has an account.');

            return self::FAILURE;
        }

        $generated = ($this->option('password') ?? '') === '';
        $password = $generated ? Str::password(24, symbols: false) : (string) $this->option('password');
        if (mb_strlen($password) < 12) {
            $this->error('The password must be at least 12 characters.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($installer, $name, $email, $password): void {
            $installer->seedRolesAndPermissions();
            $admin = $installer->createSuperAdmin(['name' => $name, 'email' => $email, 'password' => $password]);
            $installer->finalize($admin);
        });

        $this->info("Super Admin created: {$email}");
        if ($generated) {
            $this->line("Password (shown once, store it in a password manager): {$password}");
        }

        return self::SUCCESS;
    }
}
