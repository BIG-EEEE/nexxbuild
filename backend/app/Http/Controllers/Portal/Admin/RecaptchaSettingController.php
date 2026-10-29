<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRecaptchaSettingRequest;
use App\Models\RecaptchaSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RecaptchaSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        abort_unless($request->user()->can('manage-settings'), 403);

        $settings = RecaptchaSetting::current();

        return Inertia::render('Portal/Admin/Settings/RecaptchaSettings', [
            'enabled' => $settings->enabled,
            'mode' => $settings->mode,
            'site_key' => $settings->site_key,
            'hasSecretKey' => filled($settings->secret_key),
            'score_threshold' => $settings->score_threshold,
            'isConfigured' => $settings->isConfigured(),
        ]);
    }

    public function update(UpdateRecaptchaSettingRequest $request): RedirectResponse
    {
        $settings = RecaptchaSetting::current();
        $data = $request->safe()->except('secret_key');

        if ($secret = $request->input('secret_key')) {
            $data['secret_key'] = $secret;
        }

        $settings->update($data);

        return back()->with('success', 'reCAPTCHA settings updated.');
    }
}
