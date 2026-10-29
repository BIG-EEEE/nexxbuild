<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetLinkTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The core security property: an attacker submitting a real vs. fake
     * email must not be able to tell the difference from the response —
     * only whether an email actually goes out differs, which the response
     * itself never reveals.
     */
    public function test_the_response_message_is_identical_for_an_existing_and_a_nonexistent_email(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'real@example.com']);

        $realResponse = $this->post('/forgot-password', ['email' => 'real@example.com']);
        $realMessage = $realResponse->baseResponse->getSession()->get('status');

        $fakeResponse = $this->post('/forgot-password', ['email' => 'nobody@example.com']);
        $fakeMessage = $fakeResponse->baseResponse->getSession()->get('status');

        $this->assertNotNull($realMessage);
        $this->assertSame($realMessage, $fakeMessage);
    }

    public function test_a_reset_link_is_actually_sent_for_a_real_account(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'real@example.com']);

        $this->post('/forgot-password', ['email' => 'real@example.com']);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_no_notification_is_sent_for_a_nonexistent_email(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com']);

        Notification::assertNothingSent();
    }

    public function test_a_malformed_email_still_fails_normal_validation(): void
    {
        $response = $this->post('/forgot-password', ['email' => 'not-an-email']);

        $response->assertSessionHasErrors('email');
    }
}
