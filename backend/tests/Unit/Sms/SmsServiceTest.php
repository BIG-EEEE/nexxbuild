<?php

namespace Tests\Unit\Sms;

use App\Models\SmsSetting;
use App\Services\Sms\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    use RefreshDatabase;

    private function enable(array $overrides = []): void
    {
        SmsSetting::current()->update(array_merge([
            'enabled' => true,
            'api_endpoint' => 'https://api.example.com/sms/send',
            'api_key' => 'a-real-key',
        ], $overrides));
    }

    public function test_it_refuses_to_send_when_disabled(): void
    {
        SmsSetting::current()->update(['enabled' => false]);

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertFalse($result['ok']);
    }

    public function test_it_refuses_to_send_when_not_fully_configured(): void
    {
        SmsSetting::current()->update(['enabled' => true, 'api_endpoint' => null, 'api_key' => null]);

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertFalse($result['ok']);
    }

    public function test_a_successful_send_reports_ok(): void
    {
        $this->enable();
        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertTrue($result['ok']);
    }

    public function test_a_provider_rejection_reports_failure_not_an_exception(): void
    {
        $this->enable();
        Http::fake(['api.example.com/*' => Http::response(['error' => 'invalid number'], 422)]);

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertFalse($result['ok']);
    }

    public function test_an_unreachable_provider_reports_failure_not_an_exception(): void
    {
        $this->enable();
        Http::fake(function () {
            throw new ConnectionException('timed out');
        });

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertFalse($result['ok']);
    }

    public function test_more_than_five_sends_to_the_same_recipient_in_an_hour_are_throttled(): void
    {
        $this->enable();
        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        $sms = app(SmsService::class);

        for ($i = 0; $i < 5; $i++) {
            $sms->send('+233500000001', 'hello');
        }

        $result = $sms->send('+233500000001', 'hello');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Too many', $result['message']);
    }

    public function test_the_throttle_is_scoped_per_recipient_not_global(): void
    {
        $this->enable();
        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        $sms = app(SmsService::class);

        for ($i = 0; $i < 5; $i++) {
            $sms->send('+233500000002', 'hello');
        }

        // A different recipient has its own, unexhausted budget.
        $result = $sms->send('+233500000003', 'hello');

        $this->assertTrue($result['ok']);
    }

    public function test_bearer_auth_sends_an_authorization_header(): void
    {
        $this->enable(['auth_method' => 'bearer', 'api_key' => 'bearer-token-value']);
        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        app(SmsService::class)->send('+233500000000', 'hello');

        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer bearer-token-value'));
    }

    public function test_header_auth_sends_the_configured_header_name(): void
    {
        $this->enable([
            'auth_method' => 'header',
            'auth_header_name' => 'X-Api-Key',
            'api_key' => 'header-key-value',
        ]);
        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        app(SmsService::class)->send('+233500000000', 'hello');

        Http::assertSent(fn ($request) => $request->hasHeader('X-Api-Key', 'header-key-value'));
    }

    public function test_query_auth_puts_the_key_in_the_request_params(): void
    {
        $this->enable([
            'auth_method' => 'query',
            'auth_query_param' => 'apikey',
            'api_key' => 'query-key-value',
            'http_method' => 'GET',
        ]);
        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        app(SmsService::class)->send('+233500000000', 'hello');

        Http::assertSent(fn ($request) => str_contains((string) $request->url(), 'apikey=query-key-value'));
    }

    /**
     * The real-world version of this attack: a compromised/malicious
     * Super-Admin points the SMS endpoint straight at a private or
     * link-local address (169.254.169.254 covers the AWS/GCP/Azure cloud
     * metadata endpoint) to pivot into the internal network via this
     * server-side HTTP call. This must never reach Http:: at all.
     */
    public function test_it_refuses_to_send_to_the_cloud_metadata_address(): void
    {
        $this->enable(['api_endpoint' => 'http://169.254.169.254/latest/meta-data/']);
        Http::fake();

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertFalse($result['ok']);
        Http::assertNothingSent();
    }

    public function test_it_refuses_to_send_to_a_loopback_address(): void
    {
        $this->enable(['api_endpoint' => 'http://127.0.0.1:6379/']);
        Http::fake();

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertFalse($result['ok']);
        Http::assertNothingSent();
    }

    public function test_it_refuses_to_send_to_a_private_network_address(): void
    {
        $this->enable(['api_endpoint' => 'http://10.0.0.5/sms']);
        Http::fake();

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertFalse($result['ok']);
        Http::assertNothingSent();
    }

    public function test_a_genuine_public_endpoint_is_still_allowed(): void
    {
        $this->enable(['api_endpoint' => 'https://8.8.8.8/sms/send']);
        Http::fake(['8.8.8.8/*' => Http::response(['status' => 'ok'], 200)]);

        $result = app(SmsService::class)->send('+233500000000', 'hello');

        $this->assertTrue($result['ok']);
    }

    public function test_the_api_key_never_appears_in_a_log_message(): void
    {
        $this->enable(['api_key' => 'must-never-be-logged']);
        Http::fake(['api.example.com/*' => Http::response(['status' => 'ok'], 200)]);

        Log::shouldReceive('info')
            ->once()
            ->with('SMS send attempted', \Mockery::on(
                fn ($context) => ! str_contains(json_encode($context), 'must-never-be-logged'),
            ));

        app(SmsService::class)->send('+233500000000', 'hello');
    }
}
