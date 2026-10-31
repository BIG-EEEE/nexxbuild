<?php

namespace App\Services\Sms;

use App\Contracts\SmsProvider;
use App\Models\SmsSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The one internal call site every SMS-sending feature goes through
 * (M18 follow-up §4) -- OTP, notifications, form submissions, future
 * client notifications. Nothing outside this class ever talks to
 * SmsProvider directly, so provider-specific concerns never leak into
 * controllers. This is infrastructure only: nothing in the app
 * automatically sends SMS anywhere yet, since no existing feature
 * currently requires it.
 */
class SmsService
{
    private const MAX_PER_HOUR_PER_RECIPIENT = 5;

    public function __construct(private readonly SmsProvider $provider) {}

    public function isEnabled(): bool
    {
        $settings = SmsSetting::current();

        return $settings->enabled && $settings->isConfigured();
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function send(string $to, string $message): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'message' => 'SMS is not enabled or not fully configured.'];
        }

        $throttleKey = 'sms-send|'.$to;

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_PER_HOUR_PER_RECIPIENT)) {
            return ['ok' => false, 'message' => 'Too many messages sent to this number recently. Please try again later.'];
        }

        $result = $this->provider->send($to, $message);

        RateLimiter::hit($throttleKey, 3600);

        // Never logs the message body or recipient in full -- only that
        // a send was attempted and its outcome, matching the same
        // discipline as every other outbound-integration client in this
        // app (LicenseClient, UpdateClient).
        Log::info('SMS send attempted', ['ok' => $result->ok, 'networkError' => $result->networkError]);

        return ['ok' => $result->ok, 'message' => $result->message ?? ($result->ok ? 'Sent.' : 'The message could not be sent.')];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function sendTest(string $to): array
    {
        return $this->send($to, 'This is a test message from '.config('app.name').'.');
    }
}
