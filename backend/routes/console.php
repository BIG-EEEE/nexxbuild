<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// M14 — the only evidence the status page's "Scheduled Tasks" service has
// that cron is actually invoking the scheduler at all.
Schedule::command('status:heartbeat')->everyFiveMinutes()->withoutOverlapping();

// Drains the database queue (QUEUE_CONNECTION=database, the default --
// see docs/manual/38-queue-system.md §4 Option A) every minute, riding
// on the same single cron entry the scheduler itself already needs.
// Without this, every queued job (OTP emails, order confirmations,
// thumbnail generation) just accumulates in the `jobs` table forever on
// a standard shared-hosting deploy that has no separate persistent
// worker or second cron entry -- confirmed as the actual root cause of
// a real "OTP email never arrives" report: the login flow worked
// correctly and queued the email, nothing was ever running to send it.
// --stop-when-empty exits once drained rather than idling; --max-time
// keeps a single run from ever overlapping the next minute's
// schedule:run on a slow host.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();

// M15 — periodic re-validation against KMD-Platform. Interval is KMD
// Agency's own documented policy (config/licensing.php), not one
// KMD-Platform's API prescribes. A no-op whenever no license is
// activated, and never fails the scheduler run on a network outage.
//
// NexxBuild headless mode (config/cms.php) makes no outbound call to the KMD licence or update
// servers: this is the owner's own instance and nothing phones home.
if (! config('cms.headless')) {
    Schedule::command('license:validate')
        ->cron('0 */'.max(1, (int) config('licensing.validation_interval_hours')).' * * *')
        ->withoutOverlapping();

    // M18 §D — checks only, never installs. Installing an update is always
    // an explicit Super Admin action from Platform → License.
    Schedule::command('updates:check')
        ->cron('0 */'.max(1, (int) config('updates.check_interval_hours')).' * * *')
        ->withoutOverlapping();
}

// WebP copies of uploaded and static images, served by public/.htaccess to
// browsers that accept WebP. Skips anything already converted, so the
// hourly run is near-free; it exists so new uploads get a copy too.
Schedule::command('media:webp')->hourly()->withoutOverlapping();
