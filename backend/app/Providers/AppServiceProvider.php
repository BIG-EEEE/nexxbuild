<?php

namespace App\Providers;

use App\Contracts\SmsProvider;
use App\Models\EmailSetting;
use App\Models\PlatformOperationsSetting;
use App\Services\Media\ImageProcessingService;
use App\Services\Sms\ConfiguredSmsProvider;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ImageProcessingService::class, fn () => new ImageProcessingService(
            maxSafePixels: config('media.max_safe_pixels'),
            thumbnailMaxDimension: config('media.thumbnail_max_dimension'),
            syncByteBudget: config('media.sync_processing_byte_budget'),
            variantMaxDimensions: config('media.variant_max_dimensions'),
        ));

        // M18 follow-up §4 -- the only concrete SmsProvider today; bound
        // by interface so SmsService (and tests) never depend on it
        // directly.
        $this->app->bind(SmsProvider::class, ConfiguredSmsProvider::class);

        // Shared hosting: wait out "Too many connections" bursts instead of
        // answering with a 500 (see RetryingMySqlConnector).
        $this->app->bind('db.connector.mysql', \App\Database\RetryingMySqlConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->applyEmailSettings();
        $this->applyPlatformOperationsSettings();

        // The dashboard route is named `portal.dashboard`, not `dashboard`,
        // so Laravel's default RedirectIfAuthenticated can't find it and
        // falls back to `/`. Without this, an already-logged-in user who
        // hits a `guest` route (e.g. clicking "Access Portal" on the
        // marketing site) gets bounced back to the homepage instead of
        // their dashboard.
        RedirectIfAuthenticated::redirectUsing(fn () => route('portal.dashboard'));
    }

    /**
     * Override the SMTP mailer with the DB-configured EmailSetting (M12
     * §6) when a Super Admin has actually turned it on — until then the
     * app keeps using whatever `.env`/config/mail.php already has, so an
     * unconfigured install never silently breaks outgoing mail. Guarded
     * against the table not existing yet (a fresh install before
     * migrations run, or `artisan migrate` itself booting the app).
     */
    private function applyEmailSettings(): void
    {
        try {
            if (! Schema::hasTable('email_settings')) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        $settings = EmailSetting::current();

        if (! $settings->enabled || ! $settings->isConfigured()) {
            return;
        }

        config([
            'mail.default' => $settings->driver,
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $settings->host,
            'mail.mailers.smtp.port' => $settings->port,
            'mail.mailers.smtp.username' => $settings->username,
            'mail.mailers.smtp.password' => $settings->password,
            'mail.mailers.smtp.scheme' => $settings->transportScheme(),
            'mail.from.address' => $settings->from_address,
            'mail.from.name' => $settings->from_name ?? config('mail.from.name'),
        ]);

        if ($settings->reply_to) {
            config(['mail.reply_to' => ['address' => $settings->reply_to, 'name' => $settings->from_name]]);
        }
    }

    /**
     * A configuration audit flagged these three values as env-only despite
     * being the kind of thing a Super Admin reasonably expects to tune
     * without editing code — this overrides each one individually only
     * when actually set, so an install that never opens this settings
     * screen keeps behaving exactly as it did on env/config alone. Runs
     * before routes/console.php's schedule registration (which reads
     * these same config keys to build its cron expressions), so a saved
     * override takes effect on the very next scheduler tick with no
     * redeploy needed.
     */
    private function applyPlatformOperationsSettings(): void
    {
        try {
            if (! Schema::hasTable('platform_operations_settings')) {
                return;
            }
        } catch (Throwable) {
            return;
        }

        $settings = PlatformOperationsSetting::current();

        if ($settings->update_check_interval_hours !== null) {
            config(['updates.check_interval_hours' => $settings->update_check_interval_hours]);
        }

        if ($settings->license_validation_interval_hours !== null) {
            config(['licensing.validation_interval_hours' => $settings->license_validation_interval_hours]);
        }

        if ($settings->media_max_upload_kb !== null) {
            config(['media.max_upload_kb' => $settings->media_max_upload_kb]);
        }
    }
}
