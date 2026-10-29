<?php

namespace App\Services\Payments;

use App\Models\PaymentSetting;
use App\Support\Demo\DemoMode;
use RuntimeException;

/**
 * The one place that knows which PaymentGateway class corresponds to a
 * given provider (M11 §16) — checkout code asks `make()` for "the active
 * gateway"; webhook/callback code asks `forProvider()` for the specific
 * gateway a given Payment was actually made through, since that can
 * differ from whichever provider is active *now* (M11 follow-up:
 * multi-provider support) if the store switches provider mid-flight.
 *
 * While DemoMode::enabled() is true, both methods always hand back
 * DemoPaymentGateway regardless of what's configured — a demo install
 * must never be able to reach a real Paystack/Stripe secret, even one a
 * buyer mistakenly typed into the (demo-locked) payment settings form.
 */
class PaymentGatewayFactory
{
    public static function make(): PaymentGateway
    {
        if (DemoMode::enabled()) {
            return new DemoPaymentGateway;
        }

        $settings = PaymentSetting::active();

        if (! $settings) {
            throw new RuntimeException('No payment provider is currently enabled.');
        }

        return self::build($settings);
    }

    public static function forProvider(string $provider): PaymentGateway
    {
        if (DemoMode::enabled() || $provider === DemoPaymentGateway::PROVIDER) {
            return new DemoPaymentGateway;
        }

        return self::build(PaymentSetting::forProvider($provider));
    }

    private static function build(PaymentSetting $settings): PaymentGateway
    {
        return match ($settings->provider) {
            'paystack' => new PaystackGateway($settings),
            'stripe' => new StripeGateway($settings),
            default => throw new RuntimeException("Unsupported payment provider: {$settings->provider}"),
        };
    }
}
