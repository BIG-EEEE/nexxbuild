<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\User;
use App\Support\Demo\DemoAccounts;
use App\Support\Demo\DemoMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Creates/refreshes the fixed demo login accounts (M17.2). Idempotent —
 * safe to run repeatedly (e.g. from `demo:reset`) since every account is
 * upserted by its fixed email rather than duplicated. Deliberately a
 * no-op outside demo mode: a real customer install has no reason to ever
 * gain these accounts, even by an admin discovering and running the
 * command out of curiosity.
 */
class SeedDemoAccounts extends Command
{
    protected $signature = 'demo:accounts';

    protected $description = 'Create or refresh the fixed KMD Agency demo login accounts.';

    public function handle(): int
    {
        if (! DemoMode::enabled()) {
            $this->info('DEMO_MODE is not enabled — nothing to do.');

            return self::SUCCESS;
        }

        $demoClient = Client::query()->firstOrCreate(
            ['email' => 'demo-client-company@kmdagency.demo'],
            ['name' => 'Adom Digital Ltd', 'phone' => '+233 24 555 0142'],
        );

        foreach (DemoAccounts::all() as $key => $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make(DemoAccounts::PASSWORD),
                    'is_active' => true,
                    'client_id' => $key === 'client' ? $demoClient->id : null,
                ],
            );

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$account['role']]);

            $this->line("Seeded {$account['label']}: {$account['email']}");
        }

        return self::SUCCESS;
    }
}
