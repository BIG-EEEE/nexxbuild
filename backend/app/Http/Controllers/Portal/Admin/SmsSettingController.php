<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSmsSettingRequest;
use App\Models\SmsSetting;
use App\Services\Sms\SmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Super-Admin-facing configuration for the generic SMS provider
 * (M18 follow-up §4) -- same edit/update/test shape as
 * RecaptchaSettingController/EmailSettingController. api_key/api_secret
 * are never sent to the frontend, even masked -- only whether one is
 * currently set (hasApiKey/hasApiSecret), matching how RecaptchaSetting's
 * secret_key is handled.
 */
class SmsSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        abort_unless($request->user()->can('manage-communications'), 403);

        // Some installs don't have the sms_settings table yet (e.g. a
        // demo/preview deployment intentionally held back from this
        // feature) — 404 rather than let SmsSetting::current()'s
        // firstOrCreate() throw a raw SQL error against a missing table.
        abort_unless(Schema::hasTable('sms_settings'), 404);

        $settings = SmsSetting::current();

        return Inertia::render('Portal/Admin/Communications/SmsSettings', [
            'enabled' => $settings->enabled,
            'provider_name' => $settings->provider_name,
            'api_endpoint' => $settings->api_endpoint,
            'http_method' => $settings->http_method,
            'auth_method' => $settings->auth_method,
            'auth_header_name' => $settings->auth_header_name,
            'auth_query_param' => $settings->auth_query_param,
            'hasApiKey' => filled($settings->api_key),
            'hasApiSecret' => filled($settings->api_secret),
            'sender_id' => $settings->sender_id,
            'to_param' => $settings->to_param,
            'message_param' => $settings->message_param,
            'sender_param' => $settings->sender_param,
            'extra_params' => $settings->extra_params ?? [],
            'isConfigured' => $settings->isConfigured(),
        ]);
    }

    public function update(UpdateSmsSettingRequest $request): RedirectResponse
    {
        abort_unless(Schema::hasTable('sms_settings'), 404);

        $settings = SmsSetting::current();
        $data = $request->safe()->except(['api_key', 'api_secret']);

        // Blank means "leave the existing secret alone" -- same
        // write-only convention as every other credential field in this
        // app (RecaptchaSettingController, PaymentSettingController).
        if ($request->filled('api_key')) {
            $data['api_key'] = $request->input('api_key');
        }
        if ($request->filled('api_secret')) {
            $data['api_secret'] = $request->input('api_secret');
        }

        $settings->update($data);

        return back()->with('success', 'SMS settings updated.');
    }

    public function test(Request $request, SmsService $sms): RedirectResponse
    {
        abort_unless($request->user()->can('manage-communications'), 403);
        abort_unless(Schema::hasTable('sms_settings'), 404);

        $validated = Validator::make($request->all(), [
            'to' => ['required', 'string', 'max:20'],
        ])->validate();

        $settings = SmsSetting::current();

        if (! $settings->enabled || ! $settings->isConfigured()) {
            return back()->with(
                'error',
                'SMS sending is not enabled yet — turn on "Enabled" above, fill in the required fields, and save before sending a test.'
            );
        }

        $result = $sms->sendTest($validated['to']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
