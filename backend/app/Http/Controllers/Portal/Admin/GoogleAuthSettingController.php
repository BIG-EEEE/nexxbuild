<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGoogleAuthSettingRequest;
use App\Models\GoogleAuthSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GoogleAuthSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        abort_unless($request->user()->can('manage-settings'), 403);

        $settings = GoogleAuthSetting::current();

        return Inertia::render('Portal/Admin/Settings/GoogleAuthSettings', [
            'enabled' => $settings->enabled,
            'client_id' => $settings->client_id,
            // Never the raw secret — only whether one has been set.
            'hasClientSecret' => filled($settings->client_secret),
            'callbackUrl' => route('auth.google.callback'),
            'isConfigured' => $settings->isConfigured(),
        ]);
    }

    public function update(UpdateGoogleAuthSettingRequest $request): RedirectResponse
    {
        $settings = GoogleAuthSetting::current();
        $data = $request->safe()->except('client_secret');

        if ($secret = $request->input('client_secret')) {
            $data['client_secret'] = $secret;
        }

        $settings->update($data);

        return back()->with('success', 'Google sign-in settings updated.');
    }
}
