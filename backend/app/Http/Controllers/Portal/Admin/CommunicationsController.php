<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M12 Communications hub — mirrors the M10 Website Manager / M11
 * Commerce hub pattern exactly: an entry point over email configuration,
 * templates, and delivery log, not three separate top-level nav items.
 */
class CommunicationsController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('manage-communications'), 403);

        return Inertia::render('Portal/Admin/Communications/Index', [
            'failedEmailCount' => EmailLog::query()->where('status', 'failed')->count(),
            // Some installs (e.g. a demo/preview deployment intentionally
            // held back from a newer feature) may not have this table yet
            // even though the shared frontend bundle always ships the SMS
            // card's markup -- checked at request time rather than baked
            // into a config flag, so the card simply reappears on its own
            // the moment a real migration adds the table, no redeploy of
            // this controller required.
            'smsAvailable' => Schema::hasTable('sms_settings'),
        ]);
    }
}
