<?php

namespace Tests\Unit\Services\Security;

use App\Models\RecaptchaSetting;
use App\Services\Security\RecaptchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecaptchaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_is_a_no_op_when_recaptcha_is_disabled(): void
    {
        RecaptchaSetting::current()->update(['enabled' => false]);

        $this->assertTrue(app(RecaptchaService::class)->verify(null));
        $this->assertTrue(app(RecaptchaService::class)->verify('anything'));
    }

    public function test_a_missing_token_is_rejected_when_enabled(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
        ]);

        $this->assertFalse(app(RecaptchaService::class)->verify(null));
        $this->assertFalse(app(RecaptchaService::class)->verify(''));
    }

    /**
     * The core security property this whole feature exists for: a
     * client-side "success" claim is never trusted — only a real,
     * server-side verified response counts.
     */
    public function test_a_forged_client_side_success_is_not_trusted_without_real_verification(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'mode' => 'v3',
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
            'score_threshold' => 0.5,
        ]);

        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false]),
        ]);

        $this->assertFalse(app(RecaptchaService::class)->verify('a-token-an-attacker-made-up'));
    }

    public function test_a_genuinely_successful_v3_verification_above_threshold_passes(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'mode' => 'v3',
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
            'score_threshold' => 0.5,
        ]);

        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'contact',
            ]),
        ]);

        $this->assertTrue(app(RecaptchaService::class)->verify('real-token', 'contact'));
    }

    public function test_a_v3_score_below_threshold_is_rejected(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'mode' => 'v3',
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
            'score_threshold' => 0.7,
        ]);

        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.3,
                'action' => 'contact',
            ]),
        ]);

        $this->assertFalse(app(RecaptchaService::class)->verify('low-score-token', 'contact'));
    }

    public function test_a_mismatched_v3_action_is_rejected(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'mode' => 'v3',
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
            'score_threshold' => 0.5,
        ]);

        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.9,
                'action' => 'login',
            ]),
        ]);

        $this->assertFalse(app(RecaptchaService::class)->verify('wrong-action-token', 'contact'));
    }

    public function test_a_provider_outage_fails_closed_not_open(): void
    {
        RecaptchaSetting::current()->update([
            'enabled' => true,
            'site_key' => 'site-key',
            'secret_key' => 'secret-key',
        ]);

        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response([], 500),
        ]);

        $this->assertFalse(app(RecaptchaService::class)->verify('token-during-outage'));
    }
}
