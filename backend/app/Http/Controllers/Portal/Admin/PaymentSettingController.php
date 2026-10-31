<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePaymentSettingRequest;
use App\Models\PaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PaymentSettingController extends Controller
{
    public function edit(): Response
    {
        $this->authorize('view', PaymentSetting::forProvider('paystack'));

        $providers = collect(PaymentSetting::PROVIDERS)->map(function (array $meta, string $provider) {
            $settings = PaymentSetting::forProvider($provider);

            return [
                'provider' => $provider,
                'label' => $meta['label'],
                'region' => $meta['region'],
                'enabled' => $settings->enabled,
                'test_mode' => $settings->test_mode,
                'public_key' => $settings->public_key,
                'currency' => $settings->currency,
                // Built by hand rather than passing the model through —
                // secrets must never reach the browser even in redacted
                // form (M11 §17), only whether one has been set at all.
                'hasSecretKey' => $settings->isConfigured(),
                'hasWebhookSecret' => filled($settings->webhook_secret),
                'webhookUrl' => route("webhooks.{$provider}"),
            ];
        })->values();

        return Inertia::render('Portal/Admin/Commerce/PaymentSettings', [
            'providers' => $providers,
        ]);
    }

    public function update(UpdatePaymentSettingRequest $request): RedirectResponse
    {
        $provider = $request->validated('provider');
        $settings = PaymentSetting::forProvider($provider);

        $data = $request->safe()->except(['provider', 'secret_key', 'webhook_secret']);

        // Blank means "leave the stored secret alone" — only overwrite it
        // when the admin actually typed a new value.
        if ($secret = $request->input('secret_key')) {
            $data['secret_key'] = $secret;
        }
        if ($webhookSecret = $request->input('webhook_secret')) {
            $data['webhook_secret'] = $webhookSecret;
        }

        DB::transaction(function () use ($settings, $data, $provider) {
            // Only one provider is ever "active" at checkout — enabling
            // this one means every other provider's row must be disabled.
            if ($data['enabled'] ?? false) {
                PaymentSetting::query()->where('provider', '!=', $provider)->update(['enabled' => false]);
            }

            $settings->update($data);
        });

        return back()->with('success', 'Payment settings updated.');
    }
}
