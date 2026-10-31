<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\PendingTwoFactorChallenge;
use App\Models\User;
use App\Support\Demo\DemoAccounts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class OtpLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function login(User $user, string $password = 'password'): void
    {
        $this->post('/login', ['email' => $user->email, 'password' => $password]);
    }

    private function currentChallenge(): ?PendingTwoFactorChallenge
    {
        $id = $this->app['session']->get('otp.challenge_id');

        return $id ? PendingTwoFactorChallenge::find($id) : null;
    }

    public function test_a_correct_password_alone_does_not_create_a_session(): void
    {
        $user = User::factory()->create();

        $this->login($user);

        $this->assertGuest();
    }

    public function test_a_correct_password_issues_an_otp_challenge_and_emails_a_code(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->login($user);

        Mail::assertSent(OtpMail::class, fn ($mail) => $mail->hasTo($user->email));

        $challenge = $this->currentChallenge();
        $this->assertNotNull($challenge);
        $this->assertSame($user->id, $challenge->user_id);
    }

    public function test_the_otp_code_is_stored_hashed_never_in_plaintext(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->login($user);

        $challenge = $this->currentChallenge();
        $this->assertNotNull($challenge);
        // A raw 6-digit code is always exactly 6 numeric characters; a
        // bcrypt/argon hash never is — this alone proves it isn't stored
        // as plaintext, without needing to know the real code.
        $this->assertFalse(ctype_digit($challenge->code_hash) && strlen($challenge->code_hash) === 6);
    }

    public function test_correct_otp_verification_creates_the_session(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        $challenge = $this->currentChallenge();
        $code = $this->plaintextCodeFor($challenge);

        $this->post('/otp/verify', ['code' => $code])
            ->assertRedirect('/portal');

        $this->assertAuthenticatedAs($user);
    }

    public function test_incorrect_otp_is_rejected_and_increments_attempts(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        $challenge = $this->currentChallenge();

        $this->post('/otp/verify', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertSame(1, $challenge->fresh()->attempts);
    }

    public function test_otp_locks_out_after_five_failed_attempts(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        $challenge = $this->currentChallenge();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/otp/verify', ['code' => '000000']);
        }

        $this->assertSame(5, $challenge->fresh()->attempts);

        // The 6th attempt, even with the real code, is refused — the
        // attempt budget is exhausted, not just individually wrong codes.
        $code = $this->plaintextCodeFor($challenge->fresh());
        $this->post('/otp/verify', ['code' => $code]);

        $this->assertGuest();
    }

    public function test_an_expired_otp_is_rejected(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        $challenge = $this->currentChallenge();
        $code = $this->plaintextCodeFor($challenge);
        $challenge->update(['expires_at' => now()->subMinute()]);

        $this->post('/otp/verify', ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_verified_otp_cannot_be_reused(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        $challenge = $this->currentChallenge();
        $code = $this->plaintextCodeFor($challenge);

        $this->post('/otp/verify', ['code' => $code])->assertRedirect('/portal');
        $this->post('/logout');

        // The session's challenge marker is gone after the first
        // successful verification, so re-posting the same code with no
        // active challenge falls back to the login page rather than
        // re-authenticating.
        $this->post('/otp/verify', ['code' => $code])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_resend_invalidates_the_previous_code(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        $challenge = $this->currentChallenge();
        $oldCode = $this->plaintextCodeFor($challenge);

        $this->post('/otp/resend');

        $this->post('/otp/verify', ['code' => $oldCode])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_resend_does_not_reset_the_attempt_count(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        $challenge = $this->currentChallenge();
        $this->post('/otp/verify', ['code' => '000000']);
        $this->assertSame(1, $challenge->fresh()->attempts);

        $this->post('/otp/resend');

        $this->assertSame(1, $challenge->fresh()->attempts);
    }

    public function test_resend_is_rate_limited(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->login($user);

        for ($i = 0; $i < 3; $i++) {
            $this->post('/otp/resend');
        }

        $this->post('/otp/resend')->assertStatus(429);
    }

    public function test_demo_account_login_shows_the_code_on_screen_and_never_emails_it(): void
    {
        Mail::fake();
        config(['demo.enabled' => true]);
        $account = DemoAccounts::all()['super-admin'];
        $user = User::factory()->create([
            'email' => $account['email'],
            'password' => Hash::make(DemoAccounts::PASSWORD),
        ]);
        Role::findOrCreate('Super Admin');
        $user->assignRole('Super Admin');

        $this->login($user, DemoAccounts::PASSWORD);

        Mail::assertNothingSent();

        $this->get('/otp/verify')->assertInertia(fn ($page) => $page
            ->component('Auth/VerifyOtp')
            ->where('demoCode', fn ($code) => is_string($code) && strlen($code) === 6));
    }

    public function test_a_non_demo_account_never_gets_an_on_screen_code_even_with_demo_mode_enabled(): void
    {
        Mail::fake();
        config(['demo.enabled' => true]);
        $user = User::factory()->create();

        $this->login($user);

        $this->get('/otp/verify')->assertInertia(fn ($page) => $page
            ->component('Auth/VerifyOtp')
            ->where('demoCode', null));

        Mail::assertSent(OtpMail::class);
    }

    /**
     * The plaintext code only ever exists for the instant it's generated
     * (it's hashed before the challenge row is even saved) -- tests that
     * need to verify successfully have to intercept it as it's minted,
     * via the actual code path a real OTP would leave the system by:
     * the (faked) email that would have been sent. Grabs the most
     * recently sent mail matching the code currently on the challenge's
     * hash, so a resend (which sends a second mail for the same user)
     * still resolves to the right code.
     */
    private function plaintextCodeFor(PendingTwoFactorChallenge $challenge): string
    {
        $challenge = $challenge->fresh();

        $match = Mail::sent(OtpMail::class)
            ->first(fn ($mail) => $mail->hasTo($challenge->user->email) && Hash::check($mail->code, $challenge->code_hash));

        $this->assertNotNull($match, 'No sent OtpMail matches this challenge\'s current code hash.');

        return $match->code;
    }

    public function test_a_mail_server_outage_returns_to_the_login_form_instead_of_a_500(): void
    {
        $user = User::factory()->create();
        Mail::shouldReceive('to')->andThrow(new TransportException('Network is unreachable'));

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, PendingTwoFactorChallenge::count());
    }

    /**
     * OTP_DISABLED is a temporary emergency escape hatch for the SMTP
     * outage (2026-10-31): with it set, a correct password logs in
     * immediately and no challenge is ever created. Off by default.
     */
    public function test_otp_disabled_flag_logs_in_immediately_with_no_challenge(): void
    {
        config(['cms.otp_disabled' => true]);

        $user = User::factory()->create();

        $this->login($user);

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, PendingTwoFactorChallenge::count());
    }

    public function test_otp_is_required_by_default(): void
    {
        $user = User::factory()->create();

        $this->login($user);

        $this->assertGuest();
        $this->assertSame(1, PendingTwoFactorChallenge::count());
    }
}
