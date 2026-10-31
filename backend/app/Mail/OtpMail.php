<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The login OTP email (M18 §C). The plaintext code only ever exists here
 * long enough to render the template -- nothing about this class logs it,
 * and the code itself is never stored anywhere except hashed
 * (see PendingTwoFactorChallenge::code_hash).
 *
 * Deliberately NOT ShouldQueue -- OTP delivery blocks the login flow the
 * user is actively waiting on, so it must never depend on a queue worker
 * (a scheduled `queue:work` tick, a Supervisor process, anything) ever
 * running. A real production incident on shared hosting confirmed this:
 * the cron entry driving the scheduled worker silently stopped firing,
 * and OTP mail sat queued and undelivered with no visible error anywhere
 * until a customer reported it. Sending synchronously trades a few
 * hundred milliseconds of SMTP latency on the login request for OTP
 * delivery that can never be silently starved by unrelated infrastructure.
 */
class OtpMail extends Mailable
{
    use SerializesModels;

    public function __construct(public readonly string $code, public readonly int $expiresInMinutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your sign-in code',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.auth.otp',
            with: [
                'code' => $this->code,
                'expiresInMinutes' => $this->expiresInMinutes,
            ],
        );
    }
}
