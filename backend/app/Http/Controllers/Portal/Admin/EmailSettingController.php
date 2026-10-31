<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmailSettingRequest;
use App\Mail\TestEmail;
use App\Models\EmailSetting;
use App\Services\Communications\EmailLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Super-Admin-only outgoing-mail configuration (M12 §6) — gated on
 * `manage-communications`, the same platform-identity boundary
 * PaymentSettingController uses for `manage-settings`.
 */
class EmailSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        abort_unless($request->user()->can('manage-communications'), 403);

        $settings = EmailSetting::current();

        return Inertia::render('Portal/Admin/Communications/EmailSettings', [
            'settings' => [
                'driver' => $settings->driver,
                'host' => $settings->host,
                'port' => $settings->port,
                'username' => $settings->username,
                'encryption' => $settings->encryption,
                'from_address' => $settings->from_address,
                'from_name' => $settings->from_name,
                'reply_to' => $settings->reply_to,
                'enabled' => $settings->enabled,
                // Never the raw password — only whether one is set.
                'hasPassword' => filled($settings->password),
                'isConfigured' => $settings->isConfigured(),
            ],
        ]);
    }

    public function update(UpdateEmailSettingRequest $request): RedirectResponse
    {
        $settings = EmailSetting::current();
        $data = $request->safe()->except('password');

        if ($password = $request->input('password')) {
            $data['password'] = $password;
        }

        $settings->update($data);

        return back()->with('success', 'Email settings updated.');
    }

    public function test(Request $request, EmailLogger $logger): RedirectResponse
    {
        abort_unless($request->user()->can('manage-communications'), 403);

        $validated = Validator::make($request->all(), [
            'to' => ['required', 'email'],
        ])->validate();

        // AppServiceProvider only swaps in the real SMTP mailer once
        // Enabled is on — otherwise Mail::send() silently succeeds
        // against the `log` driver (writes to storage/logs, never
        // actually transmits) with no error at all. A real deployment
        // hit exactly this: "sent" a test email that never arrived,
        // because the SMTP fields were filled in but Enabled was still
        // off. Catching it here means the test button tells the truth
        // instead of reporting a false positive.
        $settings = EmailSetting::current();
        if (! $settings->enabled || ! $settings->isConfigured()) {
            return back()->with(
                'error',
                'Email sending is not enabled yet — turn on "Enabled" above and save before sending a test.'
            );
        }

        try {
            Mail::to($validated['to'])->send(new TestEmail);

            $logger->logSent(
                templateKey: 'test_email',
                recipientEmail: $validated['to'],
                subject: 'Test email from '.config('app.name'),
            );

            return back()->with('success', "Test email sent to {$validated['to']}.");
        } catch (Throwable $e) {
            $logger->logFailed(
                templateKey: 'test_email',
                recipientEmail: $validated['to'],
                subject: 'Test email from '.config('app.name'),
                errorMessage: $e->getMessage(),
            );

            // Never claim success when the provider rejected it (M12 §6)
            // — the underlying transport error is the whole point of a
            // test-send action, so it's shown, not swallowed.
            return back()->with('error', "Test email failed: {$e->getMessage()}");
        }
    }
}
