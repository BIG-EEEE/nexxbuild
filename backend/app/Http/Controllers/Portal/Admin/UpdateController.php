<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\UpdateCheckState;
use App\Models\UpdateHistory;
use App\Services\Updates\UpdateService;
use App\Services\Updates\UpdateTransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * The Software Updates section of Platform → License (M18 §D). Kept
 * separate from LicenseController to avoid growing that controller's
 * scope — same manage-settings-gated route group, no new permission.
 */
class UpdateController extends Controller
{
    public function check(UpdateService $updates): RedirectResponse
    {
        $result = $updates->checkForUpdate();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Deliberately reads nothing from the request body beyond what's
     * needed to identify who initiated it — the release to install is
     * always resolved fresh from KMD-Platform's own /update/check
     * response inside UpdateTransactionService, never from any
     * client-supplied field. Posting an extraneous field (e.g. a
     * hypothetical update_url) here has no effect on anything.
     */
    public function install(Request $request, UpdateTransactionService $transaction): RedirectResponse
    {
        try {
            $history = $transaction->run($request->user());

            return back()->with(
                $history->status === 'completed' ? 'success' : 'error',
                $history->status === 'completed'
                    ? "Updated to version {$history->new_version}."
                    : 'The update failed and was rolled back. See Update History for details.',
            );
        } catch (Throwable $e) {
            return back()->with('error', 'The update could not be completed: '.$e->getMessage());
        }
    }

    /**
     * @return array{updateCheck: array<string, mixed>, updateHistory: list<array<string, mixed>>, currentVersion: string}
     */
    public static function pageProps(UpdateService $updates): array
    {
        $state = UpdateCheckState::current();

        $history = [];
        foreach (UpdateHistory::query()->latest('started_at')->limit(10)->get() as $entry) {
            $history[] = [
                'previousVersion' => $entry->previous_version,
                'newVersion' => $entry->new_version,
                'startedAt' => $entry->started_at,
                'completedAt' => $entry->completed_at,
                'status' => $entry->status,
                'failureReason' => $entry->failure_reason,
            ];
        }

        return [
            'updateCheck' => [
                'latestVersion' => $state->latest_available_version,
                'updateAvailable' => $state->update_available,
                'changelog' => $state->changelog,
                'lastCheckedAt' => $state->last_checked_at,
                'lastCheckOutcome' => $state->last_check_outcome,
                'lastErrorMessage' => $state->last_error_message,
            ],
            'updateHistory' => $history,
            'currentVersion' => $updates->currentVersion(),
        ];
    }
}
