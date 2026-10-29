<?php

namespace App\Services\Updates;

use App\Models\LicenseState;
use App\Models\UpdateCheckState;
use App\Services\Licensing\LicenseService;

/**
 * The orchestration layer between KMD Agency's admin UI/scheduler and
 * {@see UpdateClient} -- mirrors {@see LicenseService}'s
 * relationship to LicenseClient. Reuses the already-activated license
 * (no separate update-specific credential) and config('app.version') as
 * the single current-version source of truth.
 */
class UpdateService
{
    public function __construct(private readonly UpdateClient $client) {}

    /**
     * @return array{ok: bool, unreachable: bool, message: string, updateAvailable: bool}
     */
    public function checkForUpdate(): array
    {
        $license = LicenseState::current();

        if (! $license->isCurrentlyValid()) {
            return [
                'ok' => false,
                'unreachable' => false,
                'message' => 'A valid, active license is required to check for updates.',
                'updateAvailable' => false,
            ];
        }

        $currentVersion = (string) config('app.version', '1.0.0');
        $result = $this->client->check((string) $license->license_key, (string) $license->domain, $currentVersion);

        $state = UpdateCheckState::current();

        if ($result->networkError) {
            $state->update([
                'last_checked_at' => now(),
                'last_check_outcome' => 'unreachable',
                'last_error_message' => $result->message,
            ]);

            return [
                'ok' => false,
                'unreachable' => true,
                'message' => $result->message ?? 'Could not reach the update server.',
                'updateAvailable' => false,
            ];
        }

        if (! $result->ok) {
            $state->update([
                'last_checked_at' => now(),
                'last_check_outcome' => 'failed',
                'last_error_message' => $result->message,
            ]);

            return [
                'ok' => false,
                'unreachable' => false,
                'message' => $result->message ?? 'Unable to check for updates.',
                'updateAvailable' => false,
            ];
        }

        // Never trust the manifest's own update_available flag blindly --
        // recompute it from a real numeric version comparison against
        // this installation's actual current version, the same
        // comparator KMD-Platform itself uses server-side
        // (version_compare(), confirmed in that codebase's own
        // UpdateService::check()) rather than a naive string comparison.
        $updateAvailable = $result->newVersion !== null
            && version_compare($result->newVersion, $currentVersion, '>');

        $state->update([
            'latest_available_version' => $result->newVersion,
            'update_available' => $updateAvailable,
            'changelog' => $result->changelog,
            'last_checked_at' => now(),
            'last_check_outcome' => 'checked',
            'last_error_message' => null,
        ]);

        return [
            'ok' => true,
            'unreachable' => false,
            'message' => $updateAvailable ? 'A newer version is available.' : 'You are up to date.',
            'updateAvailable' => $updateAvailable,
        ];
    }

    public function currentVersion(): string
    {
        return (string) config('app.version', '1.0.0');
    }
}
